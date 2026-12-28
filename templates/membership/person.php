<?php
/**
 * Údaje jedné osoby v členské přihlášce.
 *
 * @var array $args {
 *     @type int|string $index          0 = plátce; `__i__` = předloha další osoby.
 *     @type callable   $field          Vykreslí pole, viz membership/field.
 *     @type array      $countries      Kód země => název.
 *     @type string     $magazine_price Cena s měnou; prázdné, když se předplatné nenabízí.
 *     @type string     $family_rule    Kdo smí tvořit rodinu.
 * }
 */

use Kct\Membership\Sex;

defined( 'ABSPATH' ) || exit;

$index    = $args['index'];
$is_payer = 0 === $index;
$field    = static function ( string $name, array $field_args ) use ( $args, $index ): void {
	$html = $args['field'](
		array_merge(
			$field_args,
			array(
				'id'   => 'kct-person-' . $index . '-' . $name,
				'name' => $name,
			)
		)
	);

	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escapuje šablona pole.
};
// Automatické vyplnění prohlížeče patří jen plátci, jinak by do všech osob nabízel jeho údaje.
$autocomplete = static fn( string $token ): string => $is_payer ? $token : 'off';
$address_id   = 'kct-person-' . $index . '-address';
// Návrhy adres z RÚIAN nabízí ulice, číslo popisné i obec, viz skript formuláře.
$address_list = 'kct-person-' . $index . '-address-list';
?>
<fieldset class="kct-membership__person" data-person>
	<legend class="kct-membership__title" data-person-title><?php echo $is_payer ? esc_html__( 'První osoba (platí příspěvek)', 'kct' ) : esc_html__( 'Další osoba', 'kct' ); ?></legend>

	<?php if ( ! $is_payer ) : ?>
		<button type="button" class="button btn--ghost kct-membership__remove" data-remove-person><?php esc_html_e( 'Odebrat osobu', 'kct' ); ?></button>
		<div class="kct-membership__family">
			<?php
			$field(
				'family',
				array(
					'label_html' => sprintf(
						/* translators: %s: „s první osobou“, skript ho nahradí „s osobou“ a jménem. */
						esc_html__( 'Patří do rodiny %s', 'kct' ),
						sprintf(
							'<span data-payer-name data-template="%s">%s</span>',
							/* translators: %s: jméno první osoby v přihlášce. */
							esc_attr__( 's osobou %s', 'kct' ),
							esc_html__( 's první osobou', 'kct' )
						)
					),
					'type'       => 'checkbox',
					'help'       => $args['family_rule'],
				)
			);
			?>
		</div>
	<?php endif; ?>

	<div class="kct-membership__names">
		<?php
		$field(
			'title_before',
			array(
				'label'        => __( 'Titul před', 'kct' ),
				'autocomplete' => $autocomplete( 'honorific-prefix' ),
			)
		);
		$field(
			'first_name',
			array(
				'label'        => __( 'Jméno', 'kct' ),
				'required'     => true,
				'autocomplete' => $autocomplete( 'given-name' ),
			)
		);
		$field(
			'last_name',
			array(
				'label'        => __( 'Příjmení', 'kct' ),
				'required'     => true,
				'autocomplete' => $autocomplete( 'family-name' ),
			)
		);
		$field(
			'title_after',
			array(
				'label'        => __( 'Titul za', 'kct' ),
				'autocomplete' => $autocomplete( 'honorific-suffix' ),
			)
		);
		?>
	</div>

	<div class="kct-membership__details">
		<div class="kct-membership__birth">
			<?php
			$field(
				'birth_number',
				array(
					'label'        => __( 'Rodné číslo', 'kct' ),
					'required'     => true,
					'inputmode'    => 'numeric',
					'autocomplete' => 'off',
				)
			);
			?>
			<p class="kct-membership__help" data-born aria-live="polite"></p>
		</div>
		<?php
		$field(
			'sex',
			array(
				'label'    => __( 'Pohlaví', 'kct' ),
				'required' => true,
				'type'     => 'radio',
				'options'  => Sex::labels(),
			)
		);
		$field(
			'citizenship',
			array(
				'label'    => __( 'Občanství', 'kct' ),
				'required' => true,
				'type'     => 'select',
				'options'  => $args['countries'],
				'value'    => 'CZ',
			)
		);
		$field(
			'email',
			array(
				'label'        => __( 'E-mail', 'kct' ),
				'required'     => true,
				'type'         => 'email',
				'autocomplete' => $autocomplete( 'email' ),
				'help'         => $is_payer
					? __( 'Pošleme na něj platební údaje a průkaz.', 'kct' )
					: __( 'Pošleme na něj průkaz.', 'kct' ),
			)
		);
		$field(
			'phone',
			array(
				'label'        => __( 'Telefon', 'kct' ),
				'type'         => 'tel',
				'autocomplete' => $autocomplete( 'tel' ),
			)
		);
		?>
	</div>

	<h3 class="kct-membership__subhead"><?php esc_html_e( 'Adresa', 'kct' ); ?></h3>
	<?php
	if ( ! $is_payer ) {
		$field(
			'same_address',
			array(
				// Jméno první osoby doplní skript; přihlášku může vyplňovat i někdo, kdo v ní není.
				'label_html' => sprintf(
					/* translators: %s: jméno první osoby v přihlášce. */
					esc_html__( 'Bydlí na stejné adrese jako %s', 'kct' ),
					'<span data-payer-name>' . esc_html__( 'první osoba', 'kct' ) . '</span>'
				),
				'type'       => 'checkbox',
				'checked'    => true,
			)
		);
		echo '<p class="kct-membership__help kct-membership__same" data-same-address></p>';
	}
	?>
	<div class="kct-membership__address" id="<?php echo esc_attr( $address_id ); ?>" data-address>
		<?php
		$field(
			'street',
			array(
				'label'        => __( 'Ulice', 'kct' ),
				'required'     => true,
				'autocomplete' => 'off',
				'listbox'      => $address_list,
				'help'         => __( 'Podle ulice, čísla a obce nabídneme adresy, výběrem se doplní celá.', 'kct' ),
			)
		);
		?>
		<ul class="kct-membership__suggest" id="<?php echo esc_attr( $address_list ); ?>" role="listbox" aria-label="<?php esc_attr_e( 'Návrhy adres', 'kct' ); ?>" tabindex="-1" data-address-list hidden></ul>
		<?php
		$field(
			'house_number',
			array(
				'label'        => __( 'Číslo popisné', 'kct' ),
				'required'     => true,
				'listbox'      => $address_list,
				'autocomplete' => 'off',
			)
		);
		$field(
			'orientation_number',
			array(
				'label'        => __( 'Číslo orientační', 'kct' ),
				'autocomplete' => 'off',
			)
		);
		$field(
			'city',
			array(
				'label'        => __( 'Obec', 'kct' ),
				'required'     => true,
				'listbox'      => $address_list,
				'autocomplete' => $autocomplete( 'address-level2' ),
			)
		);
		$field(
			'city_part',
			array(
				'label'        => __( 'Městská část', 'kct' ),
				'autocomplete' => $autocomplete( 'address-level3' ),
			)
		);
		$field(
			'postcode',
			array(
				'label'        => __( 'PSČ', 'kct' ),
				'required'     => true,
				'autocomplete' => $autocomplete( 'postal-code' ),
			)
		);
		$field(
			'country',
			array(
				'label'        => __( 'Země', 'kct' ),
				'required'     => true,
				'type'         => 'select',
				'options'      => $args['countries'],
				'value'        => 'CZ',
				'autocomplete' => $autocomplete( 'country' ),
			)
		);
		?>
	</div>

	<h3 class="kct-membership__subhead"><?php esc_html_e( 'Členství', 'kct' ); ?></h3>
	<div class="kct-membership__options">
		<?php
		$field(
			'disabled',
			array(
				// Údaj o zdraví: souhlas je přímo v popisku, zaškrtnutím ho člověk dává výslovně.
				'label' => __( 'Má průkaz ZTP nebo ZTP/P a souhlasí s jeho uvedením v evidenci KČT', 'kct' ),
				'type'  => 'checkbox',
				'help'  => __( 'Nepovinné. Použijeme ho pro výši příspěvku a zápis do evidence.', 'kct' ),
			)
		);

		if ( '' !== $args['magazine_price'] ) {
			$field(
				'magazine',
				array(
					'label' => __( 'Předplatné časopisu Turista', 'kct' ),
					'type'  => 'checkbox',
					/* translators: %s: cena. */
					'help'  => sprintf( __( '%s na rok', 'kct' ), $args['magazine_price'] ),
				)
			);
		}
		?>
	</div>
</fieldset>
