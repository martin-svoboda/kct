<?php

namespace Kct\Membership;

use KctDeps\Wpify\Template\WordPressTemplate;

/**
 * Stránka přihlášky pro zpracovatele bez účtu na webu.
 *
 * Samotné otevření odkazu nic nemění: odkazy v poště otevírají i antiviry
 * a náhledy. Všechno, co něco mění, je POST.
 */
class ReviewPage {
	const PASSWORD_FIELD = 'kct_membership_password';

	public function __construct(
		private Applications $applications,
		private AccessLinks $links,
		private ReviewPresenter $presenter,
		private Notifier $notifier,
		private WordPressTemplate $template
	) {
	}

	/** Visí na `template_redirect` před vykreslením vzhledu. */
	public function maybe_render(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- odkaz z e-mailu nonce mít nemůže; akce ji ověřují v ReviewPresenter::handle().
		$id = absint( $_GET[ AccessLinks::ID_ARG ] ?? 0 );

		if ( ! $id ) {
			return;
		}

		$this->send_headers();

		$token       = sanitize_key( wp_unslash( $_GET[ AccessLinks::TOKEN_ARG ] ?? '' ) );
		$application = $this->applications->find( $id );
		$email       = $application ? $this->links->resolve( $application, $token, $this->notifier->recipients() ) : '';

		if ( '' === $email ) {
			status_header( 404 );
			$this->show( array( 'message' => __( 'Odkaz neplatí. Otevřete ho prosím přímo z e-mailu, nebo se zeptejte správce webu.', 'kct' ) ) );
		}

		$url = $this->links->url( $application, $email );

		if ( ! $this->links->is_unlocked() ) {
			$this->ask_password( $application, $url );
		}

		$done = $this->presenter->handle( $application, $email );

		if ( null !== $done ) {
			wp_safe_redirect( add_query_arg( ReviewPresenter::RESULT_ARG, $done ? 'ok' : 'chyba', $url ), 303 );
			exit;
		}

		$result = sanitize_key( wp_unslash( $_GET[ ReviewPresenter::RESULT_ARG ] ?? '' ) );
		// phpcs:enable

		$this->show( array( 'content' => $this->presenter->render( $application, $url, $result ) ) );
	}

	private function ask_password( \Kct\Models\MembershipModel $application, string $url ): void {
		$message = '';

		if ( $this->links->is_locked( $application ) ) {
			status_header( 429 );
			$this->show( array( 'message' => __( 'Heslo bylo několikrát zadané špatně. Zkuste to prosím za čtvrt hodiny.', 'kct' ) ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- přihlášení heslem; heslo se neupravuje, jen porovnává s otiskem.
		if ( isset( $_POST[ self::PASSWORD_FIELD ] ) && is_string( $_POST[ self::PASSWORD_FIELD ] ) ) {
			if ( $this->links->unlock( $application, wp_unslash( $_POST[ self::PASSWORD_FIELD ] ) ) ) {
				wp_safe_redirect( $url, 303 );
				exit;
			}

			$message = __( 'Heslo nesouhlasí.', 'kct' );
		}
		// phpcs:enable

		$this->show(
			array(
				'message'  => $message,
				'password' => true,
				'url'      => $url,
			)
		);
	}

	/** Stránka nesmí skončit v cache, ve vyhledávači ani v odkazující adrese. */
	private function send_headers(): void {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Frame-Options: DENY' );
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	}

	private function show( array $args ): void {
		$html = $this->template->render(
			'membership/page',
			null,
			array_merge(
				array(
					'content'  => '',
					'message'  => '',
					'password' => false,
					'url'      => '',
				),
				$args
			)
		);

		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- šablona si výstup escapuje sama.
		exit;
	}
}
