<?php
/**
 * Členská přihláška: osoby vlevo, příspěvek a ceník vpravo, na úzké obrazovce
 * příspěvek v liště dole.
 *
 * @var array $args {
 *     @type callable $field        Vykreslí pole, viz membership/field.
 *     @type callable $person       Vykreslí osobu s daným pořadím.
 *     @type string   $steps        Hotové HTML kroků přihlášky.
 *     @type int      $year         Rok členství.
 *     @type array    $price_list   Řádky ceníku: popisek => cena s měnou.
 *     @type string   $privacy_text Proč web chce rodné číslo.
 *     @type string   $privacy_url  Odkaz na zásady ochrany osobních údajů.
 *     @type array    $script_data  Údaje pro skript formuláře.
 * }
 */

defined( 'ABSPATH' ) || exit;

$submit_label = __( 'Pokračovat k platbě', 'kct' );
?>
<form class="kct-membership" data-kct-membership novalidate>
	<noscript><p><?php esc_html_e( 'Formulář potřebuje zapnutý JavaScript.', 'kct' ); ?></p></noscript>

	<div class="kct-membership__layout">
		<div class="kct-membership__main">
			<?php echo $args['steps']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona membership/steps. ?>

			<p class="kct-membership__intro"><?php esc_html_e( 'Vyplňte údaje všech, které přihlašujete. Příspěvek se spočítá sám.', 'kct' ); ?></p>

			<?php // Bez role="alert": hlášku přečte přesun fokusu a průběžné úpravy seznamu by čtečka hlásila při psaní. ?>
			<div class="kct-membership__alert" data-alert tabindex="-1" hidden></div>

			<div class="kct-membership__persons" data-persons>
				<?php echo $args['person']( 0 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona osoby. ?>
			</div>

			<template data-person-template><?php echo $args['person']( '__i__' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona osoby. ?></template>

			<div class="kct-membership__guardian" data-scope="root">
				<?php
				$guardian_field = $args['field'](
					array(
						'id'       => 'kct-root-guardian',
						'name'     => 'guardian',
						'label'    => __( 'Jméno zákonného zástupce', 'kct' ),
						'required' => true,
						'help'     => __( 'Za dítě do 15 let podává přihlášku rodič nebo jiný zákonný zástupce.', 'kct' ),
					)
				);
				echo $guardian_field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona pole.
				?>
				<div class="kct-membership__website" aria-hidden="true">
					<label for="kct-root-website"><?php esc_html_e( 'Toto pole nevyplňujte', 'kct' ); ?></label>
					<input type="text" id="kct-root-website" data-field="website" tabindex="-1" autocomplete="off">
				</div>
			</div>

			<p class="kct-membership__privacy">
				<?php echo esc_html( $args['privacy_text'] ); ?>
				<a href="<?php echo esc_url( $args['privacy_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Zásady ochrany osobních údajů', 'kct' ); ?></a>
			</p>

			<div class="kct-membership__actions">
				<button type="button" class="button btn--ghost" data-add-person><?php esc_html_e( '+ Přidat další osobu', 'kct' ); ?></button>
				<button type="submit" class="button kct-membership__submit" data-submit><?php echo esc_html( $submit_label ); ?></button>
			</div>
		</div>

		<aside class="kct-membership__aside" aria-label="<?php esc_attr_e( 'Příspěvek', 'kct' ); ?>">
			<div class="kct-membership__summary">
				<span class="kct-tricolor" aria-hidden="true"></span>
				<h2 class="kct-membership__summary-title">
					<?php
					/* translators: %d: rok členství. */
					echo esc_html( sprintf( __( 'Váš příspěvek %d', 'kct' ), $args['year'] ) );
					?>
				</h2>
				<ul class="kct-membership__lines" data-lines></ul>
				<p class="kct-membership__pending" data-pending><?php esc_html_e( 'Příspěvek se ukáže po vyplnění rodného čísla.', 'kct' ); ?></p>
				<p class="kct-membership__sum">
					<span class="kct-membership__sum-label"><?php esc_html_e( 'Celkem', 'kct' ); ?></span>
					<span class="kct-membership__sum-value" data-total aria-live="polite">–</span>
				</p>
				<button type="submit" class="button kct-membership__summary-submit" data-submit><?php echo esc_html( $submit_label ); ?></button>
				<p class="kct-membership__note"><?php esc_html_e( 'Na další stránce uvidíte, kam a kolik zaplatit. Elektronický průkaz přijde e-mailem po zaplacení.', 'kct' ); ?></p>
			</div>

			<div class="kct-membership__prices">
				<h3 class="kct-membership__subhead">
					<?php
					/* translators: %d: rok členství. */
					echo esc_html( sprintf( __( 'Ceník %d', 'kct' ), $args['year'] ) );
					?>
				</h3>
				<dl>
					<?php foreach ( $args['price_list'] as $label => $price ) : ?>
						<div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $price ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
				<p>
					<?php
					/* translators: %d: rok členství. */
					echo esc_html( sprintf( __( 'Rozhoduje věk v roce %d.', 'kct' ), $args['year'] ) );
					?>
				</p>
			</div>
		</aside>
	</div>

	<div class="kct-membership__bar">
		<p class="kct-membership__sum">
			<span class="kct-membership__sum-label"><?php esc_html_e( 'Celkem', 'kct' ); ?></span>
			<span class="kct-membership__sum-value" data-total>–</span>
		</p>
		<button type="submit" class="button" data-submit><?php echo esc_html( $submit_label ); ?></button>
	</div>

	<script type="application/json" data-config><?php echo wp_json_encode( $args['script_data'], JSON_HEX_TAG | JSON_HEX_AMP ); ?></script>
</form>
