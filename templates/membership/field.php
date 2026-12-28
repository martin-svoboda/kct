<?php
/**
 * Jedno pole členské přihlášky s popiskem, nápovědou a místem pro chybu.
 *
 * @var array $args {
 *     @type string $id
 *     @type string $name         Název pole v odesílaných datech (`data-field`).
 *     @type string $label
 *     @type string $type         text | email | tel | date | checkbox | radio | select. Výchozí text.
 *     @type bool   $required     Povinné pole dostane hvězdičku.
 *     @type string $help
 *     @type string $autocomplete
 *     @type string $inputmode
 *     @type string $listbox      Id seznamu návrhů; pole je pak combobox podle WAI-ARIA.
 *     @type string $value        U selectu a přepínačů předvybraná hodnota.
 *     @type bool   $checked      U zaškrtávátka.
 *     @type array  $options      Hodnota => popisek u selectu a přepínačů.
 *     @type string $label_html   Popisek s odkazem místo `label`, už escapovaný.
 * }
 */

defined( 'ABSPATH' ) || exit;

$field_id   = $args['id'];
$field_type = $args['type'] ?? 'text';
$required   = ! empty( $args['required'] );
$help       = $args['help'] ?? '';
$label      = $args['label_html'] ?? esc_html( $args['label'] ?? '' );
$star       = $required ? '<span class="kct-membership__required" aria-hidden="true"> *</span>' : '';
$error_id   = $field_id . '-error';
$help_id    = $field_id . '-help';
$attributes = sprintf(
	' data-field="%s" aria-describedby="%s"%s%s%s%s',
	esc_attr( $args['name'] ),
	esc_attr( trim( ( $help ? $help_id : '' ) . ' ' . $error_id ) ),
	$required ? ' aria-required="true"' : '',
	empty( $args['autocomplete'] ) ? '' : ' autocomplete="' . esc_attr( $args['autocomplete'] ) . '"',
	empty( $args['inputmode'] ) ? '' : ' inputmode="' . esc_attr( $args['inputmode'] ) . '"',
	empty( $args['listbox'] ) ? '' : ' role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . esc_attr( $args['listbox'] ) . '"'
);
?>
<div class="kct-membership__field kct-membership__field--<?php echo esc_attr( $field_type ); ?>" data-wrap="<?php echo esc_attr( $args['name'] ); ?>">
	<?php // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $attributes, $label i $star jsou escapované výš. ?>
	<?php if ( 'checkbox' === $field_type ) : ?>
		<input type="checkbox" id="<?php echo esc_attr( $field_id ); ?>"<?php echo $attributes; ?><?php checked( ! empty( $args['checked'] ) ); ?>>
		<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo $label . $star; ?></label>
	<?php elseif ( 'radio' === $field_type ) : ?>
		<fieldset id="<?php echo esc_attr( $field_id ); ?>" tabindex="-1">
			<legend><?php echo $label . $star; ?></legend>
			<div class="kct-membership__radios">
				<?php foreach ( $args['options'] as $value => $option ) : ?>
					<label>
						<input type="radio" name="<?php echo esc_attr( $field_id ); ?>" value="<?php echo esc_attr( $value ); ?>"<?php echo $attributes; ?><?php checked( (string) ( $args['value'] ?? '' ), (string) $value ); ?>>
						<?php echo esc_html( $option ); ?>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
	<?php else : ?>
		<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo $label . $star; ?></label>
		<?php if ( 'select' === $field_type ) : ?>
			<select id="<?php echo esc_attr( $field_id ); ?>"<?php echo $attributes; ?>>
				<?php foreach ( $args['options'] as $value => $option ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $args['value'] ?? '', $value ); ?>><?php echo esc_html( $option ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php else : ?>
			<input type="<?php echo esc_attr( $field_type ); ?>" id="<?php echo esc_attr( $field_id ); ?>"<?php echo $attributes; ?>>
		<?php endif; ?>
	<?php endif; ?>
	<?php // phpcs:enable ?>
	<?php if ( $help ) : ?>
		<p class="kct-membership__help" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
	<?php endif; ?>
	<p class="kct-membership__error" id="<?php echo esc_attr( $error_id ); ?>" data-error hidden></p>
</div>
