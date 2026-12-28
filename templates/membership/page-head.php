<?php
/**
 * Hlavička platební a děkovací stránky přihlášky. Nahrazuje nadpis stránky
 * „Pokladna“, který styl u přihlášek skrývá.
 *
 * @var array $args {
 *     @type string   $eyebrow Předtitulek, třeba „Přihláška č. 1234“.
 *     @type string   $title   Nadpis stránky.
 *     @type string[] $lead    Odstavce pod nadpisem, i prázdné.
 *     @type bool     $done    Hotovo: zelená fajfka u nadpisu, bez drobečkové navigace.
 * }
 */

defined( 'ABSPATH' ) || exit;

$done = ! empty( $args['done'] );
?>
<header class="kct-membership-head<?php echo $done ? ' kct-membership-head--done' : ''; ?>">
	<?php if ( $done ) : ?>
		<span class="kct-membership-head__icon" aria-hidden="true">
			<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
		</span>
	<?php else : ?>
		<?php get_template_part( 'template-parts/breadcrumbs', null, array( 'muted' => true ) ); ?>
	<?php endif; ?>
	<div class="kct-membership-head__text">
		<div class="kct-eyebrow">
			<span class="kct-tricolor" aria-hidden="true"></span>
			<span class="kct-eyebrow__text"><?php echo esc_html( $args['eyebrow'] ); ?></span>
		</div>
		<h1 class="entry-title"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php foreach ( $args['lead'] ?? array() as $paragraph ) : ?>
			<p class="kct-membership-head__lead"><?php echo esc_html( $paragraph ); ?></p>
		<?php endforeach; ?>
	</div>
</header>
