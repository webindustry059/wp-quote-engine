/**
 * WP Quote Engine — Frontend form handler.
 *
 * ES6+, no jQuery dependency. Uses the REST API for rate lookup
 * and falls back to AJAX for the form submission to demonstrate both patterns.
 *
 * @package WPQuoteEngine
 */

( () => {
	'use strict';

	const form        = document.getElementById( 'wpqe-quote-form' );
	const serviceEl   = document.getElementById( 'wpqe-service' );
	const destEl      = document.getElementById( 'wpqe-destination' );
	const ratePreview = document.getElementById( 'wpqe-rate-preview' );
	const messageEl   = document.getElementById( 'wpqe-form-message' );
	const submitBtn   = form?.querySelector( '.wpqe-submit-btn' );

	if ( ! form ) return;

	// ── Rate preview (REST API) ───────────────────────────────────────────

	let rateController = null;

	const fetchRate = async () => {
		const serviceId   = serviceEl?.value;
		const destination = destEl?.value;

		if ( ! serviceId || ! destination ) {
			hideRatePreview();
			return;
		}

		// Cancel in-flight request if user changes selections quickly.
		if ( rateController ) {
			rateController.abort();
		}
		rateController = new AbortController();

		try {
			const url = new URL( `${ wpqeForm.restUrl }/rate` );
			url.searchParams.set( 'service_id', serviceId );
			url.searchParams.set( 'destination', destination );

			const response = await fetch( url.toString(), {
				signal:  rateController.signal,
				headers: { 'X-WP-Nonce': wpqeForm.restNonce },
			} );

			if ( ! response.ok ) {
				hideRatePreview();
				return;
			}

			const rate = await response.json();
			showRatePreview( rate );

		} catch ( err ) {
			if ( err.name !== 'AbortError' ) {
				hideRatePreview();
			}
		}
	};

	const showRatePreview = ( rate ) => {
		if ( ! ratePreview ) return;
		const price = parseFloat( rate.base_price ).toFixed( 2 );
		ratePreview.textContent = `Estimated base price: ${ rate.currency } $${ price }`;
		ratePreview.removeAttribute( 'hidden' );
	};

	const hideRatePreview = () => {
		if ( ! ratePreview ) return;
		ratePreview.textContent = '';
		ratePreview.setAttribute( 'hidden', '' );
	};

	if ( serviceEl ) serviceEl.addEventListener( 'change', fetchRate );
	if ( destEl )    destEl.addEventListener( 'change', fetchRate );

	// ── Form submission (AJAX) ────────────────────────────────────────────

	form.addEventListener( 'submit', async ( e ) => {
		e.preventDefault();
		setMessage( '', '' );

		const name  = form.querySelector( '[name="name"]' )?.value.trim();
		const email = form.querySelector( '[name="email"]' )?.value.trim();

		if ( ! name ) {
			setMessage( 'error', 'Please enter your name.' );
			return;
		}
		if ( ! email || ! isValidEmail( email ) ) {
			setMessage( 'error', 'Please enter a valid email address.' );
			return;
		}

		setLoading( true );

		const body = new FormData();
		body.append( 'action',      'wpqe_submit_quote' );
		body.append( 'nonce',       wpqeForm.nonce );
		body.append( 'name',        name );
		body.append( 'email',       email );
		body.append( 'service_id',  serviceEl?.value  ?? '' );
		body.append( 'destination', destEl?.value     ?? '' );
		body.append( 'details',     form.querySelector( '[name="details"]' )?.value ?? '' );

		try {
			const response = await fetch( wpqeForm.ajaxUrl, {
				method: 'POST',
				body,
			} );

			const data = await response.json();

			if ( data.success ) {
				setMessage( 'success', data.data.message );
				form.reset();
				hideRatePreview();
			} else {
				setMessage( 'error', data.data?.message ?? wpqeForm.i18n.error );
			}

		} catch ( err ) {
			setMessage( 'error', wpqeForm.i18n.error );
		} finally {
			setLoading( false );
		}
	} );

	// ── Utilities ─────────────────────────────────────────────────────────

	const setLoading = ( loading ) => {
		if ( ! submitBtn ) return;
		submitBtn.disabled = loading;
		submitBtn.textContent = loading ? wpqeForm.i18n.submitting : 'Request Quote';
	};

	const setMessage = ( type, text ) => {
		if ( ! messageEl ) return;
		messageEl.className = `wpqe-form-message ${ type ? `wpqe-form-message--${ type }` : '' }`.trim();
		messageEl.textContent = text;
	};

	const isValidEmail = ( email ) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email );

} )();
