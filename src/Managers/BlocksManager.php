<?php

namespace Kct\Managers;

use Kct\Blocks\ActionBlock;
use Kct\Blocks\CoverBlock;
use Kct\Blocks\EventsBlock;
use Kct\Blocks\EyebrowBlock;
use Kct\Blocks\ImageWithContentBlock;
use Kct\Blocks\InfoBoxesBlock;
use Kct\Blocks\InfoboxItemBlock;
use Kct\Blocks\MembershipFormBlock;
use Kct\Blocks\NewsBlock;
use Kct\Blocks\TurinkaItemsBlock;
// use Kct\Blocks\RoutesBlock;          trasy vypnuté, viz PostTypesManager
use KctDeps\Wpify\Asset\AssetFactory;
use KctDeps\Wpify\PluginUtils\PluginUtils;

final class BlocksManager {
	private $utils;
	private $asset_factory;

	public function __construct(
		PluginUtils $utils,
		AssetFactory $asset_factory,
		CoverBlock $cover_block,
		ActionBlock $action_block,
		InfoBoxesBlock $info_boxes_block,
		EventsBlock $events_block,
		// RoutesBlock $routes_block,        trasy vypnuté, viz PostTypesManager
		NewsBlock $news_block,
		TurinkaItemsBlock $turinka_items_block,
		ImageWithContentBlock $image_with_content_block,
		InfoboxItemBlock $infobox_item_block,
		EyebrowBlock $eyebrow_block,
		MembershipFormBlock $membership_form_block
	) {
		$this->utils         = $utils;
		$this->asset_factory = $asset_factory;

		$this->setup();
	}

	public function setup() {
		add_action( 'after_setup_theme', array( $this, 'editor_styles' ) );
		if ( version_compare( get_bloginfo( 'version' ), '5.8', '>=' ) ) {
			add_filter( 'block_categories_all', array( $this, 'block_categories' ) );
		} else {
			add_filter( 'block_categories', array( $this, 'block_categories' ) );
		}

		$this->asset_factory->admin_wp_script( $this->utils->get_plugin_path( 'build/block-editor.js' ) );
	}

	public function editor_styles() {
		add_theme_support( 'editor-styles' );
		add_editor_style( 'editor-style.css' );
	}

	public function block_categories( $categories ) {
		array_splice( $categories, 1, 0, array(
			array(
				'slug'  => 'kct',
				'title' => __( 'KČT', 'kct' ),
				'icon'  => null,
			)
		) );

		return $categories;
	}
}
