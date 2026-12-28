<?php
/**
 * Stav objednávky jako barevný štítek v přehledu objednávek účtu.
 *
 * @var array $args {
 *     @type string $status Kód stavu bez předpony wc-, např. on-hold.
 *     @type string $label  Název stavu.
 * }
 */

defined( 'ABSPATH' ) || exit;
?>
<span class="kct-status kct-status--<?php echo esc_attr( $args['status'] ); ?>"><?php echo esc_html( $args['label'] ); ?></span>
