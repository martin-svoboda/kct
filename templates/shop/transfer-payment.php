<?php
/**
 * Platební údaje převodu na děkovací stránce obchodu i přihlášky: QR kód,
 * řádky s tlačítkem „Kopírovat“, viz Shop\TransferPayment.
 *
 * @var array $args {
 *     @type array  $rows Řádky platebních údajů (`label`, `value`, `copy`).
 *     @type string $qr   QR kód z pluginu WPify Woo jako HTML, nebo prázdný.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="kct-membership-done__payment<?php echo $args['qr'] ? ' has-qr' : ''; ?>" aria-labelledby="kct-transfer-payment-title">
	<?php if ( $args['qr'] ) : ?>
		<div class="kct-membership-done__qr">
			<div class="kct-membership-done__qr-code">
				<?php
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML a obrázek v data: URI escapuje plugin WPify Woo, wp_kses_post by data: odstranil.
				echo $args['qr'];
				?>
			</div>
			<p><?php esc_html_e( 'Naskenujte v aplikaci banky', 'kct' ); ?></p>
		</div>
	<?php endif; ?>
	<div>
		<h2 class="kct-membership-done__title" id="kct-transfer-payment-title"><?php esc_html_e( 'Platební údaje', 'kct' ); ?></h2>
		<dl class="kct-membership-done__rows">
			<?php foreach ( $args['rows'] as $row ) : ?>
				<div>
					<dt><?php echo esc_html( $row['label'] ); ?></dt>
					<dd><?php echo esc_html( $row['value'] ); ?></dd>
					<?php if ( '' !== $row['copy'] ) : ?>
						<?php // Tlačítko ukáže až skript, bez něj by nefungovalo. ?>
						<button type="button" class="kct-membership-done__copy" data-copy="<?php echo esc_attr( $row['copy'] ); ?>" hidden>
							<?php esc_html_e( 'Kopírovat', 'kct' ); ?>
							<span class="screen-reader-text"><?php echo esc_html( $row['label'] ); ?></span>
						</button>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</dl>
		<p class="screen-reader-text" role="status" data-copy-status data-text="<?php esc_attr_e( 'Zkopírováno do schránky.', 'kct' ); ?>"></p>
	</div>
</section>
