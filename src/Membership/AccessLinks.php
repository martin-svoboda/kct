<?php

namespace Kct\Membership;

use Kct\Models\MembershipModel;

/**
 * Přístup zpracovatelů, kteří na webu nemají účet: vlastní odkaz a společné heslo.
 *
 * Token v odkazu se nikam neukládá. Skládá se z přihlášky, adresy příjemce a solí
 * z wp-config.php, takže z databáze ani její zálohy odkaz sestavit nejde. Platí
 * jen adresám, které jsou zrovna v nastavení e-mailu — kdo se odtud vyškrtne,
 * tomu přestanou fungovat i dřív poslané odkazy.
 *
 * Samotný odkaz nestačí, protože e-mail se dá přeposlat. Samotné heslo taky ne.
 */
class AccessLinks {
	const ID_ARG    = 'kct_prihlaska';
	const TOKEN_ARG = 'klic';

	const COOKIE     = 'kct_prihlasky';
	const COOKIE_TTL = 12 * HOUR_IN_SECONDS;

	const MAX_ATTEMPTS = 5;
	const LOCK_TTL     = 15 * MINUTE_IN_SECONDS;

	private const ATTEMPTS_PREFIX = 'kct_membership_attempts_';

	public function __construct( private Config $config ) {
	}

	public function url( MembershipModel $application, string $email ): string {
		return add_query_arg(
			array(
				self::ID_ARG    => $application->id,
				self::TOKEN_ARG => $this->token( $application, $email ),
			),
			home_url( '/' )
		);
	}

	/**
	 * Komu odkaz patří.
	 *
	 * @param string[] $recipients Současní příjemci e-mailu.
	 *
	 * @return string E-mail zpracovatele, nebo prázdný řetězec.
	 */
	public function resolve( MembershipModel $application, string $token, array $recipients ): string {
		foreach ( $recipients as $email ) {
			if ( hash_equals( $this->token( $application, $email ), $token ) ) {
				return $email;
			}
		}

		return '';
	}

	public function is_locked( MembershipModel $application ): bool {
		return (int) get_transient( self::ATTEMPTS_PREFIX . $application->id ) >= self::MAX_ATTEMPTS;
	}

	/** Ověří heslo a zapamatuje si ho v prohlížeči. */
	public function unlock( MembershipModel $application, string $password ): bool {
		$key = self::ATTEMPTS_PREFIX . $application->id;

		// Počítá se před ověřením, které je pomalé, ať mezitím projde co nejmíň souběžných pokusů.
		set_transient( $key, (int) get_transient( $key ) + 1, self::LOCK_TTL );

		if ( ! wp_check_password( trim( $password ), $this->config->password_hash() ) ) {
			return false;
		}

		delete_transient( $key );

		$expires = time() + self::COOKIE_TTL;

		setcookie(
			self::COOKIE,
			$expires . '|' . $this->cookie_signature( $expires ),
			array(
				'expires'  => $expires,
				'path'     => COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => (string) COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		return true;
	}

	public function is_unlocked(): bool {
		$parts   = explode( '|', sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ?? '' ) ), 2 );
		$expires = (int) $parts[0];

		return $expires > time() && hash_equals( $this->cookie_signature( $expires ), $parts[1] ?? '' );
	}

	/** Otisk hesla je součást podpisu, takže změna hesla odhlásí všechny. */
	private function cookie_signature( int $expires ): string {
		return hash_hmac( 'sha256', 'kct_membership|' . get_current_blog_id() . '|' . $expires . '|' . $this->config->password_hash(), wp_salt( 'auth' ) );
	}

	private function token( MembershipModel $application, string $email ): string {
		return hash_hmac(
			'sha256',
			implode( '|', array( 'kct_membership', get_current_blog_id(), $application->id, $application->created_at, strtolower( $email ) ) ),
			wp_salt( 'auth' )
		);
	}
}
