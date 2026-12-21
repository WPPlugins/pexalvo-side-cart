<?php
namespace Pexalvo\WooSideCart;

defined( 'ABSPATH' ) || exit;

use ET\Builder\Framework\DependencyManagement\Interfaces\DependencyInterface;
use ET\Builder\Framework\Utility\HTMLUtility;
use ET\Builder\FrontEnd\Module\Style;
use ET\Builder\Packages\Module\Layout\Components\ModuleElements\ModuleElements;
use ET\Builder\Packages\Module\Module;
use ET\Builder\Packages\Module\Options\Element\ElementClassnames;
use ET\Builder\Packages\ModuleLibrary\ModuleRegistration;

final class WooSideCartModule implements DependencyInterface {
    public function load(): void {
        add_action( 'init', array( __CLASS__, 'register_module' ) );
    }

    public static function register_module(): void {
        ModuleRegistration::register_module(
            dirname( __DIR__ ) . '/visual-builder/src',
            array(
                'render_callback' => array( __CLASS__, 'render_callback' ),
            )
        );
    }

    /** @param array<string, mixed> $args */
    public static function module_styles( $args ): void {
        $elements = $args['elements'];
        Style::add(
            array(
                'id'            => $args['id'],
                'name'          => $args['name'],
                'orderIndex'    => $args['orderIndex'],
                'storeInstance' => $args['storeInstance'],
                'styles'        => array(
                    $elements->style(
                        array(
                            'attrName'   => 'module',
                            'styleProps' => array(
                                'disabledOn' => array(
                                    'disabledModuleVisibility' => $args['settings']['disabledModuleVisibility'] ?? null,
                                ),
                            ),
                        )
                    ),
                ),
            )
        );
    }

    /** @param array{elements:ModuleElements} $args */
    public static function module_script_data( $args ): void {
        $args['elements']->script_data( array( 'attrName' => 'module' ) );
    }

    /** @param array<string, mixed> $args */
    public static function module_classnames( $args ): void {
        $args['classnamesInstance']->add(
            ElementClassnames::classnames(
                array(
                    'attrs' => $args['attrs']['module']['decoration'] ?? array(),
                )
            )
        );
    }

    /**
     * @param array<string, mixed> $attrs
     * @param string $content
     * @param \WP_Block $block
     * @param ModuleElements $elements
     */
    public static function render_callback( $attrs, $content, $block, $elements ): string {
        $launcher = \PEXALVO_Plugin::instance()->launcher_shortcode();
        $inner    = HTMLUtility::render(
            array(
                'tag'               => 'div',
                'attributes'        => array( 'class' => 'et_pb_module_inner' ),
                'childrenSanitizer' => 'et_core_esc_previously',
                'children'          => $launcher,
            )
        );

        return Module::render(
            array(
                'orderIndex'          => $block->parsed_block['orderIndex'],
                'storeInstance'       => $block->parsed_block['storeInstance'],
                'attrs'               => $attrs,
                'elements'            => $elements,
                'id'                  => $block->parsed_block['id'],
                'moduleClassName'     => 'pexalvo_divi_woo_side_cart',
                'name'                => $block->block_type->name,
                'classnamesFunction'  => array( __CLASS__, 'module_classnames' ),
                'moduleCategory'      => $block->block_type->category,
                'stylesComponent'     => array( __CLASS__, 'module_styles' ),
                'scriptDataComponent' => array( __CLASS__, 'module_script_data' ),
                'children'            => $elements->style_components( array( 'attrName' => 'module' ) ) . $inner,
            )
        );
    }
}

add_action(
    'divi_module_library_modules_dependency_tree',
    static function( $dependency_tree ) {
        $dependency_tree->add_dependency( new WooSideCartModule() );
    }
);
