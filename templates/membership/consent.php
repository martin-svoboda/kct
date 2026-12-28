<?php
/**
 * Souhlas před zaplacením členské přihlášky, na platební stránce obchodu.
 *
 * @var array $args {
 *     @type string $name         Název pole.
 *     @type string $statutes_url Odkaz na stanovy.
 *     @type string $privacy_url  Odkaz na zásady ochrany osobních údajů; prázdný, když stránka není.
 *     @type bool   $checked      Zaškrtnuto, když se stránka vrátila s chybou.
 * }
 */

defined( 'ABSPATH' ) || exit;

$consent_link = static fn( string $url, string $text ): string => '' === $url
	? esc_html( $text )
	: sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( $text ) );
?>
<p class="kct-membership-consent">
	<input type="checkbox" id="kct-membership-consent" name="<?php echo esc_attr( $args['name'] ); ?>" value="1" required aria-required="true"<?php checked( $args['checked'] ); ?>>
	<label for="kct-membership-consent">
		<?php
		printf(
			/* translators: 1: odkaz na stanovy, 2: odkaz na zásady ochrany osobních údajů. */
			esc_html__( 'Souhlasím se %1$s a se %2$s, včetně rodného čísla pro evidenci členů.', 'kct' ),
			$consent_link( $args['statutes_url'], __( 'stanovami KČT', 'kct' ) ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje $consent_link.
			$consent_link( $args['privacy_url'], __( 'zpracováním osobních údajů', 'kct' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje $consent_link.
		);
		?>
		<span class="kct-membership__required" aria-hidden="true"> *</span>
	</label>
</p>
