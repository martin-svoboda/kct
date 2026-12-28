<?php
/**
 * Samostatná stránka pro zpracovatele. Mimo vzhled webu, aby se na ni nedostaly
 * skripty třetích stran, počítadla ani widgety.
 *
 * @var array $args {
 *     @type string $content  Hotové HTML detailu; prázdné = formulář s heslem nebo hláška.
 *     @type string $message  Hláška nad formulářem.
 *     @type bool   $password Zeptat se na heslo?
 *     @type string $url      Adresa téhle stránky.
 * }
 */

use Kct\Membership\ReviewPage;

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( __( 'Členská přihláška', 'kct' ) . ' – ' . get_bloginfo( 'name' ) ); ?></title>
	<style>
		body { margin: 0; background: #f3f4f3; color: #1d1f1d; font: 16px/1.5 system-ui, sans-serif; }
		main { max-width: 46rem; margin: 0 auto; padding: 1.5rem 1rem 4rem; }
		section, .kct-password { margin: 1.5rem 0; padding: 1rem; background: #fff; border: 1px solid #d5d8d5; border-radius: .5rem; }
		table { width: 100%; border-collapse: collapse; }
		th, td { padding: .4rem .5rem .4rem 0; border-top: 1px solid #e6e8e6; text-align: left; vertical-align: middle; overflow-wrap: anywhere; }
		th { width: 35%; font-weight: 400; color: #555a55; }
		td:last-child { width: 1%; white-space: nowrap; }
		label { display: block; margin-bottom: .25rem; font-weight: 600; }
		input[type="password"] { width: 100%; max-width: 20rem; box-sizing: border-box; padding: .6rem; border: 1px solid #7a807a; border-radius: .25rem; font: inherit; }
		.button { min-height: 2.75rem; padding: .25rem .9rem; border: 1px solid #7a807a; border-radius: .25rem; background: #fff; color: inherit; font: inherit; cursor: pointer; }
		.button-primary { border-color: #1b5e37; background: #1b5e37; color: #fff; }
		.button:focus-visible, input:focus-visible { outline: 3px solid #1a66c2; outline-offset: 2px; }
		@media (max-width: 30rem) { td .button { padding: .25rem .5rem; } }
		.kct-review__actions { display: flex; flex-wrap: wrap; gap: .75rem; }
		.kct-review__notice { padding: .75rem 1rem; border-left: .25rem solid #1b5e37; background: #fff; }
		.kct-review__notice--error { border-color: #b3261e; }
	</style>
</head>
<body>
<main>
	<?php if ( '' !== $args['content'] ) : ?>
		<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hotové HTML ze šablony membership/review. ?>
	<?php else : ?>
		<h1><?php esc_html_e( 'Členská přihláška', 'kct' ); ?></h1>

		<?php if ( '' !== $args['message'] ) : ?>
			<p class="kct-review__notice kct-review__notice--error" role="alert"><?php echo esc_html( $args['message'] ); ?></p>
		<?php endif; ?>

		<?php if ( $args['password'] ) : ?>
			<form class="kct-password" method="post" action="<?php echo esc_url( $args['url'] ); ?>">
				<p>
					<label for="kct-password"><?php esc_html_e( 'Heslo zpracovatelů', 'kct' ); ?></label>
					<input type="password" id="kct-password" name="<?php echo esc_attr( ReviewPage::PASSWORD_FIELD ); ?>" autocomplete="current-password" required autofocus>
				</p>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Pokračovat', 'kct' ); ?></button>
			</form>
		<?php endif; ?>
	<?php endif; ?>
</main>
</body>
</html>
