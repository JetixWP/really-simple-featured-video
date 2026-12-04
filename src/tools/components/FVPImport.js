/**
 * Import featured videos from Featured Video Plus (2.1.0).
 *
 * Check (read only) → Import → Result, with Stop, Resume and a confirmed Undo.
 * Resume is a new run: posts that already have an RSFV video are skipped.
 *
 * @package RSFV
 */

import { useEffect, useRef, useState } from '@wordpress/element';
import { __, sprintf, _n } from '@wordpress/i18n';
import apiFetch from '@wordpress/api-fetch';

const PER_PAGE = 20;
const config = ( window.rsfvTools && window.rsfvTools.fvp ) || {};

const STATUS = {
	ready: __( 'Ready', 'rsfv' ),
	skipped: __( 'Skipped', 'rsfv' ),
	cant: __( "Can't import", 'rsfv' ),
	imported: __( 'Imported', 'rsfv' ),
	failed: __( 'Failed', 'rsfv' ),
};

const STATUS_CLASS = {
	ready: 'is-ready',
	imported: 'is-ready',
	skipped: 'is-skipped',
	cant: 'is-discarded',
	failed: 'is-discarded',
};

/**
 * Download rows as CSV.
 *
 * @param {string} name File name.
 * @param {Array}  rows Rows.
 */
function downloadCsv( name, rows ) {
	const header = [ 'post_id', 'title', 'type', 'fvp_value', 'status', 'reason' ];
	const escape = ( v ) => `"${ String( v ?? '' ).replace( /"/g, '""' ) }"`;
	const lines = [ header.join( ',' ) ].concat(
		rows.map( ( r ) =>
			[ r.id, r.title, r.type, r.fvp ? r.fvp.value : '', r.status, r.reason ].map( escape ).join( ',' )
		)
	);
	const blob = new Blob( [ lines.join( '\n' ) ], { type: 'text/csv' } );
	const link = document.createElement( 'a' );
	link.href = URL.createObjectURL( blob );
	link.download = name;
	link.click();
	URL.revokeObjectURL( link.href );
}

const Progress = ( { done, total, label } ) => (
	<div className="rsfv-fvp-progress">
		<p aria-live="polite">{ label }</p>
		<div className="rsfv-fvp-bar" role="progressbar" aria-valuemin={ 0 } aria-valuemax={ total } aria-valuenow={ done }>
			<span style={ { width: `${ total ? Math.round( ( done / total ) * 100 ) : 0 }%` } } />
		</div>
	</div>
);

const Pills = ( { counts, filter, setFilter } ) => (
	<div className="rsfv-bulk-counts rsfv-fvp-pills">
		{ Object.keys( counts ).map( ( key ) => (
			<button
				key={ key }
				type="button"
				className={ `rsfv-fvp-pill ${ filter === key ? 'is-active' : '' }` }
				aria-pressed={ filter === key }
				onClick={ () => setFilter( key ) }
			>
				{ counts[ key ].label } <strong>{ counts[ key ].count }</strong>
			</button>
		) ) }
	</div>
);

const RowsTable = ( { rows, showSet } ) => {
	const [ page, setPage ] = useState( 1 );
	const pages = Math.max( 1, Math.ceil( rows.length / PER_PAGE ) );
	const shown = rows.slice( ( page - 1 ) * PER_PAGE, page * PER_PAGE );

	useEffect( () => setPage( 1 ), [ rows.length ] );

	return (
		<>
			<table className="widefat striped rsfv-bulk-table rsfv-fvp-table">
				<thead>
					<tr>
						<th>{ __( 'Post', 'rsfv' ) }</th>
						<th>{ __( 'FVP video', 'rsfv' ) }</th>
						{ showSet && <th>{ __( 'Will set', 'rsfv' ) }</th> }
						<th>{ __( 'Status', 'rsfv' ) }</th>
					</tr>
				</thead>
				<tbody>
					{ shown.map( ( row ) => (
						<tr key={ row.id } className={ 'cant' === row.status || 'failed' === row.status ? 'is-discarded' : '' }>
							<td>
								{ row.title || __( '(no title)', 'rsfv' ) }
								<br />
								<small>
									{ row.type } · { sprintf( /* translators: %d: post ID. */ __( 'ID %d', 'rsfv' ), row.id ) }
								</small>
							</td>
							<td>
								{ row.fvp && row.fvp.host && <span className="rsfv-fvp-host">{ row.fvp.host }</span> }{ ' ' }
								<small className="rsfv-fvp-value">{ row.fvp ? row.fvp.value : '' }</small>
							</td>
							{ showSet && (
								<td>
									{ { embed: __( 'Embed', 'rsfv' ), self: __( 'Self-hosted', 'rsfv' ) }[ row.set ] || '—' }
								</td>
							) }
							<td>
								<span className={ `rsfv-bulk-status ${ STATUS_CLASS[ row.status ] || '' }` }>{ STATUS[ row.status ] || row.status }</span>
								{ row.reason && <small className="rsfv-fvp-reason">{ row.reason }</small> }
							</td>
						</tr>
					) ) }
				</tbody>
			</table>
			{ pages > 1 && (
				<div className="rsfv-fvp-pager">
					<button type="button" className="button" disabled={ page <= 1 } onClick={ () => setPage( page - 1 ) }>
						{ __( 'Previous', 'rsfv' ) }
					</button>
					<span>{ sprintf( /* translators: 1: page, 2: pages. */ __( 'Page %1$d of %2$d', 'rsfv' ), page, pages ) }</span>
					<button type="button" className="button" disabled={ page >= pages } onClick={ () => setPage( page + 1 ) }>
						{ __( 'Next', 'rsfv' ) }
					</button>
				</div>
			) }
		</>
	);
};

const FVPImport = () => {
	const [ summary, setSummary ] = useState( null );
	const [ stage, setStage ] = useState( 'start' );
	const [ rows, setRows ] = useState( [] );
	const [ results, setResults ] = useState( [] );
	const [ filter, setFilter ] = useState( 'all' );
	const [ error, setError ] = useState( '' );
	const [ undo, setUndo ] = useState( null );
	const [ importTotal, setImportTotal ] = useState( 0 );
	const stop = useRef( false );
	const undoHeading = useRef( null );
	const resultMsg = useRef( null );
	const prevStage = useRef( stage );

	const loadSummary = () =>
		apiFetch( { path: '/rsfv/v1/fvp/summary' } )
			.then( setSummary )
			.catch( () => setError( __( 'The Featured Video Plus data couldn\'t be read.', 'rsfv' ) ) );

	useEffect( () => {
		loadSummary();
	}, [] );

	useEffect( () => {
		if ( 'confirm' === stage && undoHeading.current ) {
			undoHeading.current.focus();
		}
		// The Stop or Undo button that had focus is gone: move focus to the outcome, which is also announced.
		const finished = ( 'result' === stage && 'importing' === prevStage.current ) || 'undone' === stage;
		if ( finished && resultMsg.current ) {
			resultMsg.current.focus();
		}
		prevStage.current = stage;
	}, [ stage ] );

	const runCheck = async () => {
		stop.current = false;
		setError( '' );
		setRows( [] );
		setStage( 'checking' );
		let after = 0;
		let all = [];
		try {
			for ( ;; ) {
				const res = await apiFetch( { path: `/rsfv/v1/fvp/check?after=${ after }` } );
				all = all.concat( res.rows );
				setRows( all );
				after = res.next;
				if ( res.done || stop.current ) {
					break;
				}
			}
			setFilter( 'all' );
			setStage( 'checked' );
		} catch ( e ) {
			setError( __( 'The check stopped. Check your connection and try again.', 'rsfv' ) );
			setStage( 'start' );
		}
	};

	const runImport = async ( ids ) => {
		stop.current = false;
		setError( '' );
		setResults( [] );
		setImportTotal( ids.length );
		setStage( 'importing' );
		const batch = config.batch || 25;
		let done = [];
		try {
			for ( let i = 0; i < ids.length; i += batch ) {
				const res = await apiFetch( {
					path: '/rsfv/v1/fvp/import',
					method: 'POST',
					data: { ids: ids.slice( i, i + batch ) },
				} );
				done = done.concat( res.rows );
				setResults( done );
				if ( stop.current ) {
					break;
				}
			}
			setFilter( 'all' );
			setStage( 'result' );
		} catch ( e ) {
			setError(
				sprintf(
					/* translators: 1: number done, 2: total, 3: number imported. */
					__( 'The import stopped at %1$d of %2$d. Check your connection. The %3$d videos imported so far are kept.', 'rsfv' ),
					done.length,
					ids.length,
					done.filter( ( r ) => 'imported' === r.status ).length
				)
			);
			setStage( 'stopped' );
		}
	};

	const runUndo = async () => {
		setStage( 'undoing' );
		let after = 0;
		let removed = 0;
		let kept = [];
		try {
			for ( ;; ) {
				const res = await apiFetch( { path: '/rsfv/v1/fvp/undo', method: 'POST', data: { after } } );
				removed += res.removed;
				kept = kept.concat( res.kept );
				after = res.next;
				if ( res.done ) {
					break;
				}
			}
			setUndo( { removed, kept } );
			setStage( 'undone' );
			loadSummary();
		} catch ( e ) {
			setError( __( 'Undo stopped. Check your connection and try again; it continues where it stopped.', 'rsfv' ) );
			setStage( 'result' );
		}
	};

	if ( ! summary ) {
		return <div className="rsfv-bulk rsfv-fvp">{ error ? <div className="rsfv-fvp-msg is-error"><p>{ error }</p></div> : <p>{ __( 'Loading…', 'rsfv' ) }</p> }</div>;
	}

	const ready = rows.filter( ( r ) => 'ready' === r.status );
	const errorNotice = error && (
		<div className="rsfv-fvp-msg is-error" role="alert">
			<p>{ error }</p>
		</div>
	);
	const header = (
		<header className="rsfv-bulk-header">
			<h2>{ __( 'Import from Featured Video Plus', 'rsfv' ) }</h2>
		</header>
	);

	if ( ! summary.total && ! summary.imported ) {
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				<p>{ __( 'No Featured Video Plus videos found on this site.', 'rsfv' ) }</p>
			</div>
		);
	}

	if ( 'start' === stage ) {
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				{ errorNotice }
				<p>
					{ sprintf(
						/* translators: %d: number of posts. */
						_n(
							'We found Featured Video Plus videos on %d post. Check them first: the check only reads, nothing changes until you click Import.',
							'We found Featured Video Plus videos on %d posts. Check them first: the check only reads, nothing changes until you click Import.',
							summary.total,
							'rsfv'
						),
						summary.total
					) }
				</p>
				<ul className="rsfv-fvp-bullets">
					<li>{ __( 'Posts that already have an RSFV video are skipped.', 'rsfv' ) }</li>
					<li>{ __( 'Featured Video Plus data is kept, so the import can be undone.', 'rsfv' ) }</li>
					<li>{ __( 'Deactivate Featured Video Plus after the import, so videos don\'t show twice.', 'rsfv' ) }</li>
				</ul>
				<p className="rsfv-fvp-actions">
					<button type="button" className="button button-primary" onClick={ runCheck } disabled={ ! summary.total }>
						{ sprintf( /* translators: %d: number of posts. */ _n( 'Check %d post', 'Check %d posts', summary.total, 'rsfv' ), summary.total ) }
					</button>
					{ summary.imported > 0 && (
						<button type="button" className="button rsfv-fvp-undo-open" onClick={ () => setStage( 'confirm' ) }>
							{ __( 'Undo import…', 'rsfv' ) }
						</button>
					) }
				</p>
			</div>
		);
	}

	if ( 'checking' === stage ) {
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				<Progress
					done={ rows.length }
					total={ summary.total }
					label={ sprintf( /* translators: 1: done, 2: total. */ __( 'Checking %1$d of %2$d', 'rsfv' ), rows.length, summary.total ) }
				/>
				<p className="description">{ __( 'Reading only. You can leave this page; nothing is saved by the check.', 'rsfv' ) }</p>
				<button type="button" className="button" onClick={ () => ( stop.current = true ) }>
					{ __( 'Stop', 'rsfv' ) }
				</button>
			</div>
		);
	}

	if ( 'checked' === stage ) {
		const counts = {
			all: { label: __( 'All', 'rsfv' ), count: rows.length },
			ready: { label: STATUS.ready, count: ready.length },
			skipped: { label: STATUS.skipped, count: rows.filter( ( r ) => 'skipped' === r.status ).length },
			cant: { label: STATUS.cant, count: rows.filter( ( r ) => 'cant' === r.status ).length },
		};
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				<Pills counts={ counts } filter={ filter } setFilter={ setFilter } />
				<RowsTable rows={ 'all' === filter ? rows : rows.filter( ( r ) => r.status === filter ) } showSet />
				<p className="rsfv-fvp-actions">
					<button type="button" className="button button-primary" disabled={ ! ready.length } onClick={ () => runImport( ready.map( ( r ) => r.id ) ) }>
						{ sprintf( /* translators: %d: number of videos. */ _n( 'Import %d video', 'Import %d videos', ready.length, 'rsfv' ), ready.length ) }
					</button>
					<button type="button" className="button" onClick={ () => downloadCsv( 'rsfv-fvp-check.csv', rows ) }>
						{ __( 'Download list', 'rsfv' ) }
					</button>
				</p>
			</div>
		);
	}

	if ( 'importing' === stage ) {
		const imported = results.filter( ( r ) => 'imported' === r.status ).length;
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				<Progress
					done={ results.length }
					total={ importTotal }
					label={ sprintf( /* translators: 1: done, 2: total. */ __( 'Importing %1$d of %2$d', 'rsfv' ), results.length, importTotal ) }
				/>
				<div className="rsfv-bulk-counts">
					<span>{ STATUS.imported } { imported }</span>
					<span>{ STATUS.failed } { results.length - imported }</span>
					<span>{ __( 'Left', 'rsfv' ) } { importTotal - results.length }</span>
				</div>
				<button type="button" className="button" onClick={ () => ( stop.current = true ) }>
					{ __( 'Stop', 'rsfv' ) }
				</button>{ ' ' }
				<span className="description">{ __( 'Stopping keeps what\'s imported so far.', 'rsfv' ) }</span>
			</div>
		);
	}

	if ( 'stopped' === stage ) {
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				{ errorNotice }
				<p className="rsfv-fvp-actions">
					<button type="button" className="button button-primary" onClick={ runCheck }>
						{ __( 'Resume', 'rsfv' ) }
					</button>
					<button type="button" className="button" onClick={ () => downloadCsv( 'rsfv-fvp-report.csv', results ) }>
						{ __( 'Download report', 'rsfv' ) }
					</button>
				</p>
			</div>
		);
	}

	if ( 'result' === stage || 'confirm' === stage || 'undoing' === stage ) {
		const imported = results.filter( ( r ) => 'imported' === r.status ).length;
		const failed = results.filter( ( r ) => 'failed' === r.status );
		const skipped = rows.filter( ( r ) => 'skipped' === r.status ).length;
		const cant = rows.filter( ( r ) => 'cant' === r.status ).length;
		const toUndo = Math.max( summary.imported, imported );
		return (
			<div className="rsfv-bulk rsfv-fvp">
				{ header }
				{ errorNotice }
				{ results.length > 0 && (
					<div className="rsfv-fvp-msg is-success" role="status" tabIndex="-1" ref={ resultMsg }>
						<p>
							<strong>{ sprintf( /* translators: %d: number of videos. */ _n( 'Imported %d video.', 'Imported %d videos.', imported, 'rsfv' ), imported ) }</strong>{ ' ' }
							{ sprintf(
								/* translators: 1: failed, 2: left out, 3: skipped, 4: can't import. */
								__( '%1$d failed. %2$d were left out by the check (%3$d skipped, %4$d can\'t import).', 'rsfv' ),
								failed.length,
								skipped + cant,
								skipped,
								cant
							) }
						</p>
						{ config.fvpActive && (
							<p>
								{ __( 'Now deactivate Featured Video Plus, so videos don\'t show twice.', 'rsfv' ) }{ ' ' }
								<a href={ config.pluginsUrl }>{ __( 'Go to Plugins', 'rsfv' ) }</a>
							</p>
						) }
					</div>
				) }
				{ failed.length > 0 && <RowsTable rows={ failed } showSet={ false } /> }
				{ 'confirm' === stage || 'undoing' === stage ? (
					<div className="rsfv-fvp-confirm">
						<h3 tabIndex="-1" ref={ undoHeading }>
							{ __( 'Undo the import?', 'rsfv' ) }
						</h3>
						<p>
							{ sprintf(
								/* translators: %d: number of posts. */
								__( 'This removes the featured video from the %d posts imported from Featured Video Plus. Posts whose video you changed after the import keep it. Featured Video Plus data isn\'t touched.', 'rsfv' ),
								toUndo
							) }
						</p>
						<p className="rsfv-fvp-actions">
							<button type="button" className="button button-primary rsfv-fvp-undo" disabled={ 'undoing' === stage } onClick={ runUndo }>
								{ 'undoing' === stage ? __( 'Undoing…', 'rsfv' ) : __( 'Undo import', 'rsfv' ) }
							</button>
							<button type="button" className="button" disabled={ 'undoing' === stage } onClick={ () => setStage( results.length ? 'result' : 'start' ) }>
								{ __( 'Cancel', 'rsfv' ) }
							</button>
						</p>
					</div>
				) : (
					<p className="rsfv-fvp-actions">
						{ failed.length > 0 && (
							<button type="button" className="button button-primary" onClick={ () => runImport( failed.map( ( r ) => r.id ) ) }>
								{ __( 'Retry failed', 'rsfv' ) }
							</button>
						) }
						<button type="button" className="button" onClick={ () => downloadCsv( 'rsfv-fvp-report.csv', results ) }>
							{ __( 'Download report', 'rsfv' ) }
						</button>
						<button type="button" className="button rsfv-fvp-undo-open" onClick={ () => setStage( 'confirm' ) }>
							{ __( 'Undo import…', 'rsfv' ) }
						</button>
					</p>
				) }
			</div>
		);
	}

	// Undone.
	return (
		<div className="rsfv-bulk rsfv-fvp">
			{ header }
			<div className="rsfv-fvp-msg is-success" role="status" tabIndex="-1" ref={ resultMsg }>
				<p>
					<strong>{ sprintf( /* translators: %d: number of videos. */ _n( 'Removed %d imported video.', 'Removed %d imported videos.', undo.removed, 'rsfv' ), undo.removed ) }</strong>{ ' ' }
					{ sprintf(
						/* translators: %d: number of posts. */
						_n( '%d was changed after the import, so it was kept.', '%d were changed after the import, so they were kept.', undo.kept.length, 'rsfv' ),
						undo.kept.length
					) }
				</p>
				{ undo.kept.length > 0 && (
					<ul>
						{ undo.kept.map( ( k ) => (
							<li key={ k.id }>
								{ k.title } ({ sprintf( /* translators: %d: post ID. */ __( 'ID %d', 'rsfv' ), k.id ) })
							</li>
						) ) }
					</ul>
				) }
			</div>
			<p>
				<button type="button" className="button button-primary" onClick={ runCheck }>
					{ __( 'Check posts again', 'rsfv' ) }
				</button>
			</p>
		</div>
	);
};

export default FVPImport;
