<?php
/**
 * Detail členské přihlášky s akcemi zpracovatele.
 *
 * @var array $args {
 *     @type \Kct\Models\MembershipModel $application
 *     @type WC_Order|null               $order
 *     @type bool                        $is_open
 *     @type bool                        $is_paid
 *     @type bool                        $can_confirm
 *     @type string                      $state_label
 *     @type array                       $persons     Osoby: heading, rows (popisek => hodnota).
 *     @type string                      $action_url
 *     @type string                      $result      ok | chyba | prázdný.
 * }
 */

use Kct\Membership\Applications;
use Kct\Membership\OrderFactory;
use Kct\Membership\ReviewPresenter;

defined( 'ABSPATH' ) || exit;

$application = $args['application'];
$kct_order   = $args['order'];
$number      = $kct_order ? $kct_order->get_order_number() : $application->order_id;

$payment_method = $kct_order ? OrderFactory::payment_method( $kct_order ) : '';

$button = static function ( string $action, string $label, string $confirm = '' ) use ( $args, $application ): void {
	?>
	<form method="post" action="<?php echo esc_url( $args['action_url'] ); ?>"<?php echo $confirm ? ' data-confirm="' . esc_attr( $confirm ) . '"' : ''; ?>>
		<?php wp_nonce_field( ReviewPresenter::nonce_action( $application ), '_wpnonce', false ); ?>
		<input type="hidden" name="<?php echo esc_attr( ReviewPresenter::ACTION_FIELD ); ?>" value="<?php echo esc_attr( $action ); ?>">
		<button type="submit" class="button<?php echo in_array( $action, array( Applications::ACTION_CANCEL, Applications::ACTION_CANCEL_PAID ), true ) ? '' : ' button-primary'; ?>"><?php echo esc_html( $label ); ?></button>
	</form>
	<?php
};
?>
<div class="kct-review">
	<h1><?php echo esc_html( sprintf( /* translators: %s: číslo přihlášky. */ __( 'Členská přihláška č. %s', 'kct' ), $number ) ); ?></h1>

	<?php if ( 'ok' === $args['result'] ) : ?>
		<p class="kct-review__notice" role="status"><?php esc_html_e( 'Hotovo, změna je uložená.', 'kct' ); ?></p>
	<?php elseif ( 'chyba' === $args['result'] ) : ?>
		<p class="kct-review__notice kct-review__notice--error" role="alert"><?php esc_html_e( 'Změnu se nepodařilo uložit. Mezitím mohla dorazit platba, nebo přihlášku vyřídil někdo jiný.', 'kct' ); ?></p>
	<?php endif; ?>

	<ul>
		<li><?php echo esc_html( sprintf( /* translators: %d: rok. */ __( 'Rok členství: %d', 'kct' ), $application->year ) ); ?></li>
		<li><?php echo esc_html( sprintf( /* translators: %s: datum a čas. */ __( 'Podáno: %s', 'kct' ), wp_date( 'j. n. Y H:i', $application->created_at ) ) ); ?></li>
		<?php if ( $kct_order ) : ?>
			<li><?php echo wp_kses_post( sprintf( /* translators: %s: částka. */ __( 'Částka: %s', 'kct' ), $kct_order->get_formatted_order_total() ) ); ?></li>
			<li><?php echo esc_html( sprintf( /* translators: %s: variabilní symbol. */ __( 'Variabilní symbol: %s', 'kct' ), $number ) ); ?></li>
			<?php if ( '' !== $payment_method ) : ?>
				<li><?php echo esc_html( sprintf( /* translators: %s: název platební metody z obchodu. */ __( 'Způsob platby: %s', 'kct' ), $payment_method ) ); ?></li>
			<?php endif; ?>
		<?php endif; ?>
		<li><strong><?php echo esc_html( $args['is_paid'] ? __( 'Platba dorazila', 'kct' ) : __( 'Platba zatím není potvrzená', 'kct' ) ); ?></strong></li>
		<li><strong><?php echo esc_html( $args['state_label'] ); ?></strong></li>
	</ul>

	<?php if ( ! $args['is_open'] ) : ?>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: datum a čas, 2: e-mail zpracovatele. */
					__( 'Uzavřeno %1$s, uzavřel: %2$s. Údaje členů jsou z webu smazané.', 'kct' ),
					wp_date( 'j. n. Y H:i', $application->closed_at ),
					'' === $application->closed_by ? __( 'web automaticky', 'kct' ) : $application->closed_by
				)
			);
			?>
		</p>
	<?php else : ?>
		<?php if ( ! $args['persons'] ) : ?>
			<p class="kct-review__notice kct-review__notice--error"><?php esc_html_e( 'Údaje přihlášky se nedají přečíst. Nejspíš se změnily bezpečnostní klíče webu. Vyžádejte si je od plátce znovu.', 'kct' ); ?></p>
		<?php endif; ?>

		<?php foreach ( $args['persons'] as $person ) : ?>
			<section>
				<h2><?php echo esc_html( $person['heading'] ); ?></h2>
				<table>
					<?php foreach ( $person['rows'] as $label => $value ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td><?php echo esc_html( $value ); ?></td>
							<td>
								<button type="button" class="button" data-copy="<?php echo esc_attr( $value ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: název údaje. */ __( 'Kopírovat: %s', 'kct' ), $label ) ); ?>"><?php esc_html_e( 'Kopírovat', 'kct' ); ?></button>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>
			</section>
		<?php endforeach; ?>

		<div class="kct-review__actions">
			<?php
			if ( $args['is_paid'] ) {
				$button(
					Applications::ACTION_REGISTER,
					__( 'Zapsáno v evidenci', 'kct' ),
					__( 'Opravdu jsou všechny osoby zapsané v evidenci KČT? Údaje se z webu smažou a nepůjdou obnovit.', 'kct' )
				);
			} elseif ( $args['can_confirm'] ) {
				$button(
					Applications::ACTION_CONFIRM,
					__( 'Platba dorazila', 'kct' ),
					__( 'Opravdu je na účtu celá částka? Plátci odejde e-mail, že platba dorazila.', 'kct' )
				);
			}

			$button(
				$args['is_paid'] ? Applications::ACTION_CANCEL_PAID : Applications::ACTION_CANCEL,
				__( 'Zrušit přihlášku', 'kct' ),
				$args['is_paid']
					? __( 'Přihláška je zaplacená. Zrušením se smažou údaje, peníze ale musíte plátci poslat zpátky ručně. Pokračovat?', 'kct' )
					: __( 'Opravdu přihlášku zrušit? Údaje se smažou a nepůjdou obnovit.', 'kct' )
			);
			?>
		</div>
	<?php endif; ?>
</div>

<script>
	document.querySelectorAll( '.kct-review form[data-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			if ( ! window.confirm( form.dataset.confirm ) ) {
				event.preventDefault();
			}
		} );
	} );

	document.querySelectorAll( '.kct-review [data-copy]' ).forEach( function ( button ) {
		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( button.dataset.copy ).then( function () {
				button.textContent = <?php echo wp_json_encode( __( 'Zkopírováno', 'kct' ) ); ?>;
			} );
		} );
	} );
</script>
