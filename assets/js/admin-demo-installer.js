( function ( $ ) {
	'use strict';

	$( function () {
		if ( typeof gtFpeDemoInstaller === 'undefined' ) {
			return;
		}

		var $modal       = $( '#gt-demo-modal' );
		var $title       = $( '#gt-demo-modal-title' );
		var $optionsBox      = $modal.find( '.gt-demo-modal__options' );
		var $progressBox     = $modal.find( '.gt-demo-modal__progress' );
		var $progressBarWrap = $modal.find( '.gt-progress-bar' );
		var $completeBanner  = $modal.find( '.gt-demo-modal__complete' );
		var $bar             = $modal.find( '.gt-progress-bar__fill' );
		var $log             = $modal.find( '.gt-progress-log' );
		var $error           = $modal.find( '.gt-demo-modal__error' );
		var $startBtn        = $modal.find( '.gt-js-start-import' );
		var $viewSiteBtn     = $modal.find( '.gt-js-view-site' );
		var $closeBtns       = $modal.find( '.gt-js-close-modal' );
		var $footerCloseBtn  = $modal.find( '.gt-demo-modal__footer .gt-js-close-modal' );

		var activeDemo = null;
		var isRunning  = false;

		// One-click Install / Activate WooCommerce prerequisite.
		$( document ).on( 'click', '.gt-js-setup-woo', function ( e ) {
			e.preventDefault();
			var $btn = $( this );
			if ( $btn.prop( 'disabled' ) ) {
				return;
			}
			var originalText = $btn.text();
			var wooStatus    = $btn.data( 'woo-status' );
			var $notice      = $btn.closest( '.gt-demo-woo-notice' );
			var $feedback    = $notice.find( '.gt-demo-woo-notice__feedback' );
			var busyText     = ( 'inactive' === wooStatus )
				? gtFpeDemoInstaller.i18n.activatingWoo
				: gtFpeDemoInstaller.i18n.installingWoo;

			$feedback.prop( 'hidden', true ).removeClass( 'is-success' ).text( '' );
			$btn.addClass( 'updating-message' ).prop( 'disabled', true ).text( busyText );

			$.post( gtFpeDemoInstaller.ajaxUrl, {
				action: 'gradientthemes_fpe_setup_woocommerce',
				nonce:  gtFpeDemoInstaller.nonce
			} )
				.done( function ( response ) {
					if ( response && response.success ) {
						$feedback.addClass( 'is-success' ).prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.wooReady );
						window.location.reload();
					} else {
						var msg = ( response && response.data && response.data.message )
							? response.data.message
							: gtFpeDemoInstaller.i18n.genericError;
						$btn.removeClass( 'updating-message' ).prop( 'disabled', false ).text( originalText );
						$feedback.removeClass( 'is-success' ).prop( 'hidden', false ).text( msg );
					}
				} )
				.fail( function () {
					$btn.removeClass( 'updating-message' ).prop( 'disabled', false ).text( originalText );
					$feedback.removeClass( 'is-success' ).prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.genericError );
				} );
		} );

		function resetModal() {
			$optionsBox.prop( 'hidden', false );
			$progressBox.prop( 'hidden', true );
			$progressBarWrap.prop( 'hidden', false );
			$completeBanner.prop( 'hidden', true );
			$error.prop( 'hidden', true ).text( '' );
			$bar.css( 'width', '0%' );
			$log.empty();
			$startBtn.prop( 'hidden', false ).prop( 'disabled', false ).text( gtFpeDemoInstaller.i18n.startImport || gtFpeDemoInstaller.i18n.confirmTitle );
			$viewSiteBtn.prop( 'hidden', true );
			$footerCloseBtn.text( gtFpeDemoInstaller.i18n.cancel || 'Cancel' );
			$closeBtns.prop( 'disabled', false );
			isRunning = false;
		}

		function closeModal() {
			if ( isRunning ) {
				return;
			}
			$modal.prop( 'hidden', true );
		}

		function openImportModal( demoConfig ) {
			activeDemo = demoConfig;
			resetModal();
			$title.text( gtFpeDemoInstaller.i18n.confirmTitle + ': ' + activeDemo.title );

			$modal.find( '.gt-opt-content' ).toggle( activeDemo.hasContent );
			$modal.find( '#gt-imp-content' ).prop( 'checked', activeDemo.hasContent );

			$modal.find( '.gt-opt-options' ).toggle( activeDemo.hasOptions );
			$modal.find( '#gt-imp-options' ).prop( 'checked', activeDemo.hasOptions );

			$modal.find( '.gt-opt-widgets' ).toggle( activeDemo.hasWidgets );
			$modal.find( '#gt-imp-widgets' ).prop( 'checked', activeDemo.hasWidgets );

			$modal.prop( 'hidden', false );
		}

		$( document ).on( 'click', '.gt-js-open-import', function () {
			var $card = $( this ).closest( '.gt-demo-card' );
			openImportModal( {
				slug:       $card.data( 'demo-slug' ),
				uploadId:   '',
				title:      $card.data( 'demo-title' ),
				hasContent: String( $card.data( 'has-content' ) ) === '1',
				hasOptions: String( $card.data( 'has-options' ) ) === '1',
				hasWidgets: String( $card.data( 'has-widgets' ) ) === '1'
			} );
		} );

		// Custom Demo ZIP drag & drop + AJAX upload.
		var $zipForm     = $( '#gt-demo-zip-form' );
		var $zipInput    = $( '#gt-demo-zip-input' );
		var $dropzone    = $zipForm.find( '.gt-demo-dropzone' );
		var $dropText    = $dropzone.find( '.gt-demo-dropzone__text' );
		var $zipFeedback = $( '.gt-demo-upload-card__feedback' );
		var $zipBtn      = $zipForm.find( '.gt-js-upload-zip' );
		var droppedFile  = null;

		$zipInput.on( 'change', function () {
			droppedFile = null;
			var file = this.files && this.files[0];
			$dropText.text( file ? file.name : $dropText.data( 'default' ) );
			$zipFeedback.prop( 'hidden', true ).text( '' );
		} );

		$dropzone.on( 'dragover dragenter', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			$dropzone.addClass( 'is-dragover' );
		} ).on( 'dragleave dragend drop', function ( e ) {
			e.preventDefault();
			e.stopPropagation();
			$dropzone.removeClass( 'is-dragover' );
		} ).on( 'drop', function ( e ) {
			var files = e.originalEvent && e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.files : null;
			if ( files && files.length ) {
				droppedFile = files[0];
				$dropText.text( droppedFile.name );
				$zipFeedback.prop( 'hidden', true ).text( '' );
			}
		} );

		$zipForm.on( 'submit', function ( e ) {
			e.preventDefault();
			if ( $zipBtn.prop( 'disabled' ) ) {
				return;
			}

			var file = droppedFile || ( $zipInput[0] && $zipInput[0].files && $zipInput[0].files[0] );
			if ( ! file ) {
				$zipFeedback.prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.selectZipFirst );
				return;
			}

			if ( ! /\.zip$/i.test( file.name ) ) {
				$zipFeedback.prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.invalidZipType );
				return;
			}

			var formData = new FormData();
			formData.append( 'action', 'gradientthemes_fpe_upload_demo_zip' );
			formData.append( 'nonce', gtFpeDemoInstaller.nonce );
			formData.append( 'demo_zip', file );

			$zipFeedback.prop( 'hidden', true ).text( '' );
			$zipBtn.addClass( 'updating-message' ).prop( 'disabled', true ).text( gtFpeDemoInstaller.i18n.uploadingZip );

			$.ajax( {
				url:         gtFpeDemoInstaller.ajaxUrl,
				type:        'POST',
				data:        formData,
				processData: false,
				contentType: false
			} )
				.done( function ( response ) {
					$zipBtn.removeClass( 'updating-message' ).prop( 'disabled', false ).text( gtFpeDemoInstaller.i18n.uploadZipBtn );
					if ( response && response.success && response.data ) {
						droppedFile = null;
						$zipInput.val( '' );
						$dropText.text( $dropText.data( 'default' ) );
						openImportModal( {
							slug:       '',
							uploadId:   response.data.upload_id,
							title:      response.data.title,
							hasContent: Boolean( response.data.has_content ),
							hasOptions: Boolean( response.data.has_options ),
							hasWidgets: Boolean( response.data.has_widgets )
						} );
					} else {
						var msg = ( response && response.data && response.data.message )
							? response.data.message
							: gtFpeDemoInstaller.i18n.genericError;
						$zipFeedback.prop( 'hidden', false ).text( msg );
					}
				} )
				.fail( function () {
					$zipBtn.removeClass( 'updating-message' ).prop( 'disabled', false ).text( gtFpeDemoInstaller.i18n.uploadZipBtn );
					$zipFeedback.prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.genericError );
				} );
		} );

		$( document ).on( 'click', '.gt-js-close-modal, .gt-demo-modal__backdrop', closeModal );
		$( document ).on( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && ! $modal.prop( 'hidden' ) ) {
				closeModal();
			}
		} );

		function runSteps( steps, index ) {
			if ( index >= steps.length ) {
				isRunning = false;
				$bar.css( 'width', '100%' );
				$progressBarWrap.prop( 'hidden', true );
				$completeBanner.prop( 'hidden', false );
				$startBtn.prop( 'hidden', true );
				$viewSiteBtn.prop( 'hidden', false );
				$footerCloseBtn.text( gtFpeDemoInstaller.i18n.close || 'Close' );
				$closeBtns.prop( 'disabled', false );
				return;
			}

			var stepObj = steps[ index ];
			var pct     = Math.round( ( index / steps.length ) * 100 );
			$bar.css( 'width', Math.max( 10, pct ) + '%' );

			var $li = $( '<li>', { text: '… ' + stepObj.label } ).appendTo( $log );

			var payload = ( 'woocommerce' === stepObj.step )
				? {
					action: 'gradientthemes_fpe_setup_woocommerce',
					nonce:  gtFpeDemoInstaller.nonce
				}
				: {
					action:    'gradientthemes_fpe_import_demo_step',
					nonce:     gtFpeDemoInstaller.nonce,
					demo:      activeDemo.slug || '',
					upload_id: activeDemo.uploadId || '',
					step:      stepObj.step
				};

			$.post( gtFpeDemoInstaller.ajaxUrl, payload )
				.done( function ( response ) {
					if ( response && response.success ) {
						if ( 'woocommerce' === stepObj.step ) {
							gtFpeDemoInstaller.wooStatus = 'active';
							$( '.gt-demo-woo-notice' ).slideUp( 150 );
						}
						var msg = ( response.data && response.data.message ) ? response.data.message : stepObj.label;
						$li.addClass( 'is-done' ).text( '✓ ' + msg );
						runSteps( steps, index + 1 );
					} else {
						var err = ( response && response.data && response.data.message )
							? response.data.message
							: gtFpeDemoInstaller.i18n.genericError;
						isRunning = false;
						$progressBarWrap.prop( 'hidden', true );
						$error.prop( 'hidden', false ).text( err );
						$startBtn.prop( 'disabled', false ).text( gtFpeDemoInstaller.i18n.startImport || gtFpeDemoInstaller.i18n.confirmTitle );
						$closeBtns.prop( 'disabled', false );
					}
				} )
				.fail( function () {
					isRunning = false;
					$progressBarWrap.prop( 'hidden', true );
					$error.prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.genericError );
					$startBtn.prop( 'disabled', false ).text( gtFpeDemoInstaller.i18n.startImport || gtFpeDemoInstaller.i18n.confirmTitle );
					$closeBtns.prop( 'disabled', false );
				} );
		}

		$startBtn.on( 'click', function () {
			if ( ! activeDemo || isRunning ) {
				return;
			}

			var steps = [];
			if ( 'active' !== gtFpeDemoInstaller.wooStatus ) {
				var wooLabel = ( 'inactive' === gtFpeDemoInstaller.wooStatus )
					? gtFpeDemoInstaller.i18n.stepWooActivate
					: gtFpeDemoInstaller.i18n.stepWooInstall;
				steps.push( { step: 'woocommerce', label: wooLabel } );
			}
			if ( activeDemo.hasContent && $( '#gt-imp-content' ).is( ':checked' ) ) {
				steps.push( { step: 'content', label: gtFpeDemoInstaller.i18n.stepContent } );
			}
			if ( activeDemo.hasOptions && $( '#gt-imp-options' ).is( ':checked' ) ) {
				steps.push( { step: 'options', label: gtFpeDemoInstaller.i18n.stepOptions } );
			}
			if ( activeDemo.hasWidgets && $( '#gt-imp-widgets' ).is( ':checked' ) ) {
				steps.push( { step: 'widgets', label: gtFpeDemoInstaller.i18n.stepWidgets } );
			}

			if ( ! steps.length || ( 1 === steps.length && 'woocommerce' === steps[0].step ) ) {
				$error.prop( 'hidden', false ).text( gtFpeDemoInstaller.i18n.selectAtLeastOne );
				return;
			}

			steps.push( { step: 'finalize', label: gtFpeDemoInstaller.i18n.stepFinalize } );

			isRunning = true;
			$error.prop( 'hidden', true ).text( '' );
			$optionsBox.prop( 'hidden', true );
			$progressBox.prop( 'hidden', false );
			$log.empty();
			$startBtn.prop( 'disabled', true ).text( gtFpeDemoInstaller.i18n.importing );
			$closeBtns.prop( 'disabled', true );

			runSteps( steps, 0 );
		} );
	} );
}( jQuery ) );
