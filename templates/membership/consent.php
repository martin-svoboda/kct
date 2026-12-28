<?php
/**
 * Souhlas se stanovami a potvrzení za další osoby, na platební stránce obchodu.
 *
 * Souhlas se zpracováním údajů tu schválně není: přihláška ho nepotřebuje
 * a podmiňovat jím členství nejde. O údajích informuje formulář.
 *
 * @var array $args {
 *     @type string $name           Název pole souhlasu.
 *     @type bool   $checked        Zaškrtnuto, když se stránka vrátila s chybou.
 *     @type string $statutes_url   Odkaz na stanovy.
 *     @type string $others_name    Název pole potvrzení; prázdný, když je v přihlášce jen plátce.
 *     @type bool   $others_checked
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="kct-membership-consent">
	<input type="checkbox" id="kct-membership-consent" name="<?php echo esc_attr( $args['name'] ); ?>" value="1" required aria-required="true"<?php checked( $args['checked'] ); ?>>
	<label for="kct-membership-consent">
		<?php
		printf(
			/* translators: %s: odkaz na stanovy. */
			esc_html__( 'Souhlasím se %s.', 'kct' ),
			sprintf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $args['statutes_url'] ), esc_html__( 'stanovami KČT', 'kct' ) )
		);
		?>
		<span class="kct-membership__required" aria-hidden="true"> *</span>
	</label>
</p>
<?php if ( '' !== $args['others_name'] ) : ?>
	<p class="kct-membership-consent">
		<input type="checkbox" id="kct-membership-others" name="<?php echo esc_attr( $args['others_name'] ); ?>" value="1" required aria-required="true"<?php checked( $args['others_checked'] ); ?>>
		<label for="kct-membership-others">
			<?php esc_html_e( 'Potvrzuji, že ostatní o přihlášce vědí a děti přihlašuji jako jejich zákonný zástupce nebo s jeho souhlasem.', 'kct' ); ?>
			<span class="kct-membership__required" aria-hidden="true"> *</span>
		</label>
	</p>
<?php endif; ?>
