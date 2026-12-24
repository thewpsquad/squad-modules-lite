<?php // phpcs:ignore WordPress.Files.FileName
declare( strict_types=1 );

/**
 * Charts helper.
 *
 * Pure-PHP shell builder shared by the Divi 4 and Divi 5 Charts render paths.
 * It assembles the Chart.js v4 config SERVER-SIDE and emits the `.squad-charts`
 * shell carrying that config in a `data-config` attribute, so the frontend
 * engine (`charts.ts`) just parses + instantiates `new Chart()`. It has NO Divi
 * dependency, so it boots cleanly under PHPUnit (unlike the module abstracts).
 *
 * @since   4.3.0
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 */

namespace DiviSquad\Builder\Shared\Modules\Creative\Charts;

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Direct access forbidden.' );
}

use function array_filter;
use function array_map;
use function array_slice;
use function array_values;
use function count;
use function esc_attr;
use function explode;
use function floatval;
use function in_array;
use function is_array;
use function is_numeric;
use function is_string;
use function preg_split;
use function sprintf;
use function strpos;
use function substr;
use function trim;
use function wp_json_encode;

/**
 * Charts helper.
 *
 * @since 4.3.0
 */
final class Charts_Helper {

	/**
	 * The supported Chart.js chart types.
	 *
	 * @since 4.3.0
	 *
	 * @var array<int, string>
	 */
	public const TYPES = array( 'bar', 'line', 'area', 'radar', 'pie', 'doughnut', 'polarArea', 'scatter', 'bubble' );

	/**
	 * Column roles a chart type consumes, keyed by role family.
	 *
	 * A chart is built from columns playing named parts: a bar chart needs one column of
	 * categories and one or more of numbers, a scatter needs an x and a y. The families
	 * and role slugs match Divi's own Charts module, so a table authored for one reads
	 * the same in the other.
	 *
	 * @since 5.0.0
	 *
	 * @var array<string, array<int, string>>
	 */
	public const ROLE_FAMILIES = array(
		'categorySeries' => array( 'category', 'series' ),
		'categoryValue'  => array( 'category', 'value' ),
		'scatter'        => array( 'x', 'y' ),
		'bubble'         => array( 'x', 'y', 'size' ),
	);

	/**
	 * Default color palette used when the colors textarea is empty.
	 *
	 * @since 4.3.0
	 *
	 * @var array<int, string>
	 */
	public const PALETTE = array( '#5E2EFF', '#22C55E', '#F59E0B', '#EF4444', '#3B82F6', '#EC4899', '#14B8A6', '#A855F7' );

	/**
	 * Whether a chart type token is in the allowlist.
	 *
	 * @since 4.3.0
	 *
	 * @param string $chart_type One of TYPES.
	 *
	 * @return bool
	 */
	public static function is_valid_type( string $chart_type ): bool {
		return in_array( $chart_type, self::TYPES, true );
	}

	/**
	 * Split a textarea value into trimmed, non-empty lines.
	 *
	 * @since 4.3.0
	 *
	 * @param string $value Raw textarea value.
	 *
	 * @return array<int, string>
	 */
	public static function split_lines( string $value ): array {
		$lines = preg_split( '/\r\n|\r|\n/', $value );
		if ( false === $lines ) {
			return array();
		}

		$lines = array_map( 'trim', $lines );

		return array_values(
			array_filter(
				$lines,
				static function ( $line ) {
					return '' !== $line;
				}
			)
		);
	}

	/**
	 * Parse "Name: v1,v2,v3" lines into Chart.js datasets.
	 *
	 * Each non-empty line becomes one dataset; numeric values are cast via
	 * floatval and blank cells become null. For bar/line a single cycled color
	 * is applied per dataset; for pie/doughnut the first dataset is colored
	 * per-slice (an array of per-label colors).
	 *
	 * @since 4.3.0
	 *
	 * @param string             $value        Raw datasets textarea value.
	 * @param array<int, string> $colors       Resolved color list (falls back to palette).
	 * @param string             $chart_type   One of TYPES.
	 * @param int                $border_width Dataset border width.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function parse_datasets( string $value, array $colors, string $chart_type, int $border_width ): array {
		if ( count( $colors ) === 0 ) {
			$colors = self::PALETTE;
		}

		$is_circular = 'categoryValue' === self::role_family( $chart_type );
		$lines       = self::split_lines( $value );
		$datasets    = array();

		foreach ( $lines as $index => $line ) {
			$label  = '';
			$values = $line;

			$colon = strpos( $line, ':' );
			if ( false !== $colon ) {
				$label  = trim( substr( $line, 0, $colon ) );
				$values = substr( $line, $colon + 1 );
			}

			$cells = array_map( 'trim', explode( ',', $values ) );
			$data  = array();
			foreach ( $cells as $cell ) {
				$data[] = '' === $cell ? null : floatval( $cell );
			}

			if ( $is_circular ) {
				// First dataset is colored per-slice; subsequent datasets cycle a single color.
				$slice_colors = array();
				foreach ( $data as $cell_index => $unused ) {
					$slice_colors[] = $colors[ $cell_index % count( $colors ) ];
				}

				$datasets[] = array(
					'label'           => $label,
					'data'            => $data,
					'backgroundColor' => $slice_colors,
					'borderColor'     => '#ffffff',
					'borderWidth'     => $border_width,
				);
			} else {
				$color = $colors[ $index % count( $colors ) ];

				$datasets[] = array(
					'label'           => $label,
					'data'            => $data,
					'backgroundColor' => $color,
					'borderColor'     => $color,
					'borderWidth'     => $border_width,
				);
			}
		}

		return $datasets;
	}

	/**
	 * The role family a chart type draws its columns from.
	 *
	 * @since 5.0.0
	 *
	 * @param string $chart_type One of TYPES.
	 *
	 * @return string One of the ROLE_FAMILIES keys.
	 */
	public static function role_family( string $chart_type ): string {
		if ( 'scatter' === $chart_type || 'bubble' === $chart_type ) {
			return $chart_type;
		}

		if ( in_array( $chart_type, array( 'pie', 'doughnut', 'polarArea' ), true ) ) {
			return 'categoryValue';
		}

		return 'categorySeries';
	}

	/**
	 * Normalize the table editor's columns into a predictable shape.
	 *
	 * The field stores whatever the author left behind, which may be a bare object with
	 * no label, or a column hidden rather than deleted. Everything downstream reads the
	 * result of this, so it can assume an index, a label and a visibility flag.
	 *
	 * @since 5.0.0
	 *
	 * @param array<int, mixed> $columns Raw `data.columns`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function normalize_columns( array $columns ): array {
		$normalized = array();

		foreach ( array_values( $columns ) as $index => $column ) {
			$column = is_array( $column ) ? $column : array();
			$label  = isset( $column['label'] ) && is_string( $column['label'] ) ? $column['label'] : '';
			$role   = isset( $column['role'] ) && is_string( $column['role'] ) ? $column['role'] : '';
			$color  = isset( $column['color'] ) && is_string( $column['color'] ) ? $column['color'] : '';

			$normalized[] = array(
				'index'   => $index,
				'label'   => '' !== $label ? $label : sprintf( 'Column %d', $index + 1 ),
				'visible' => false !== ( $column['visible'] ?? true ),
				'role'    => $role,
				'color'   => $color,
			);
		}

		return $normalized;
	}

	/**
	 * Assign each visible column the part it plays in this chart type.
	 *
	 * A column can say what it is (`role`), and when every part the family needs has been
	 * claimed that is what is used. Otherwise the columns are read left to right — the
	 * first is the category, the rest are the series — which is how a spreadsheet is
	 * normally laid out and means a table works before anyone has assigned anything.
	 *
	 * @since 5.0.0
	 *
	 * @param array<int, array<string, mixed>> $columns Normalized columns.
	 * @param string                           $family  Role family.
	 *
	 * @return array<string, mixed> Role slug => column (or list of columns for `series`).
	 *                              Empty when the table cannot fill the family.
	 */
	public static function assign_column_roles( array $columns, string $family ): array {
		$visible = array_values(
			array_filter(
				$columns,
				static function ( array $column ): bool {
					return true === $column['visible'];
				}
			)
		);

		$roles    = self::ROLE_FAMILIES[ $family ] ?? array();
		$assigned = array();

		foreach ( $roles as $role ) {
			$matches = array_values(
				array_filter(
					$visible,
					static function ( array $column ) use ( $role ): bool {
						return $role === $column['role'];
					}
				)
			);

			if ( count( $matches ) > 0 ) {
				$assigned[ $role ] = 'series' === $role ? $matches : $matches[0];
			}
		}

		if ( count( $assigned ) === count( $roles ) ) {
			return $assigned;
		}

		// Positional fallback: one column per role, in order, with every remaining column
		// becoming a series when the family takes several.
		$needed = count( $roles );
		if ( count( $visible ) < $needed ) {
			return array();
		}

		$positional = array();
		foreach ( $roles as $offset => $role ) {
			$positional[ $role ] = 'series' === $role
				? array_values( array_slice( $visible, $offset ) )
				: $visible[ $offset ];
		}

		return $positional;
	}

	/**
	 * Read a row's cells.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $row Raw row.
	 *
	 * @return array<int, mixed>
	 */
	private static function row_cells( $row ): array {
		return is_array( $row ) && isset( $row['cells'] ) && is_array( $row['cells'] ) ? array_values( $row['cells'] ) : array();
	}

	/**
	 * Read a row's colour, if the author set one.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $row Raw row.
	 *
	 * @return string
	 */
	private static function row_color( $row ): string {
		$color = is_array( $row ) ? ( $row['color'] ?? '' ) : '';

		return is_string( $color ) ? $color : '';
	}

	/**
	 * Cast a cell to a number, or to null when it is blank or not one.
	 *
	 * A blank cell is a gap in the series rather than a zero — Chart.js draws it as a
	 * break in the line, which is what an author who left it empty meant.
	 *
	 * @since 5.0.0
	 *
	 * @param mixed $cell Raw cell.
	 *
	 * @return float|null
	 */
	private static function cell_number( $cell ): ?float {
		if ( is_numeric( $cell ) ) {
			return (float) $cell;
		}

		return null;
	}

	/**
	 * Build Chart.js labels and datasets from the table editor's value.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $table        Raw `data` value: `columns` and `rows`.
	 * @param string               $chart_type   One of TYPES.
	 * @param array<int, string>   $colors       Palette override; falls back to PALETTE.
	 * @param int                  $border_width Dataset border width.
	 *
	 * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
	 *         Empty labels and datasets when the table cannot be read.
	 */
	public static function parse_table( array $table, string $chart_type, array $colors, int $border_width ): array {
		$empty = array(
			'labels'   => array(),
			'datasets' => array(),
		);

		$columns = is_array( $table['columns'] ?? null ) ? $table['columns'] : array();
		$rows    = is_array( $table['rows'] ?? null ) ? array_values( $table['rows'] ) : array();

		if ( count( $columns ) === 0 || count( $rows ) === 0 ) {
			return $empty;
		}

		if ( count( $colors ) === 0 ) {
			$colors = self::PALETTE;
		}

		$family    = self::role_family( $chart_type );
		$assigned  = self::assign_column_roles( self::normalize_columns( $columns ), $family );

		if ( array() === $assigned ) {
			return $empty;
		}

		if ( 'scatter' === $family || 'bubble' === $family ) {
			return self::build_point_series( $assigned, $rows, $family, $colors, $border_width );
		}

		$category = $assigned['category'];
		$labels   = array();

		foreach ( $rows as $row ) {
			$cells    = self::row_cells( $row );
			$labels[] = (string) ( $cells[ $category['index'] ] ?? '' );
		}

		if ( 'categoryValue' === $family ) {
			$value       = $assigned['value'];
			$data        = array();
			$slice_color = array();

			foreach ( $rows as $row_index => $row ) {
				$cells         = self::row_cells( $row );
				$data[]        = self::cell_number( $cells[ $value['index'] ] ?? null );
				$row_color     = self::row_color( $row );
				$slice_color[] = '' !== $row_color ? $row_color : $colors[ $row_index % count( $colors ) ];
			}

			return array(
				'labels'   => $labels,
				'datasets' => array(
					array(
						'label'           => $value['label'],
						'data'            => $data,
						'backgroundColor' => $slice_color,
						'borderColor'     => '#ffffff',
						'borderWidth'     => $border_width,
					),
				),
			);
		}

		$datasets = array();

		foreach ( $assigned['series'] as $series_index => $series ) {
			$data = array();

			foreach ( $rows as $row ) {
				$cells  = self::row_cells( $row );
				$data[] = self::cell_number( $cells[ $series['index'] ] ?? null );
			}

			$color = '' !== $series['color'] ? $series['color'] : $colors[ $series_index % count( $colors ) ];

			$datasets[] = array(
				'label'           => $series['label'],
				'data'            => $data,
				'backgroundColor' => $color,
				'borderColor'     => $color,
				'borderWidth'     => $border_width,
			);
		}

		return array(
			'labels'   => $labels,
			'datasets' => $datasets,
		);
	}

	/**
	 * Build the single dataset a scatter or bubble chart plots.
	 *
	 * Both are lists of points rather than a series against categories, so a row with a
	 * missing coordinate is dropped: Chart.js would otherwise place it at the origin and
	 * invent a data point the author never entered.
	 *
	 * @since 5.0.0
	 *
	 * @param array<string, mixed> $assigned     Role slug => column.
	 * @param array<int, mixed>    $rows         Raw rows.
	 * @param string               $family       `scatter` or `bubble`.
	 * @param array<int, string>   $colors       Resolved palette.
	 * @param int                  $border_width Dataset border width.
	 *
	 * @return array{labels: array<int, string>, datasets: array<int, array<string, mixed>>}
	 */
	private static function build_point_series( array $assigned, array $rows, string $family, array $colors, int $border_width ): array {
		$points      = array();
		$point_color = array();

		foreach ( $rows as $row_index => $row ) {
			$cells = self::row_cells( $row );
			$x     = self::cell_number( $cells[ $assigned['x']['index'] ] ?? null );
			$y     = self::cell_number( $cells[ $assigned['y']['index'] ] ?? null );

			if ( null === $x || null === $y ) {
				continue;
			}

			$point = array(
				'x' => $x,
				'y' => $y,
			);

			if ( 'bubble' === $family ) {
				$radius = self::cell_number( $cells[ $assigned['size']['index'] ] ?? null );

				if ( null === $radius ) {
					continue;
				}

				$point['r'] = $radius;
			}

			$row_color     = self::row_color( $row );
			$points[]      = $point;
			$point_color[] = '' !== $row_color ? $row_color : $colors[ $row_index % count( $colors ) ];
		}

		return array(
			'labels'   => array(),
			'datasets' => array(
				array(
					'label'           => $assigned['y']['label'],
					'data'            => $points,
					'backgroundColor' => $point_color,
					'borderColor'     => $point_color,
					'borderWidth'     => $border_width,
				),
			),
		);
	}

	/**
	 * Build the `.squad-charts` shell shared with the Divi 5 render.
	 *
	 * Assembles the Chart.js v4 config (type/data/options) server-side, encodes
	 * it into a single-quoted `data-config` attribute, and emits the canvas
	 * wrapper with an accessible `role="img"` + `aria-label`.
	 *
	 * @since 4.3.0
	 *
	 * @param array<string, mixed> $raw Resolved config. Keys (strings unless noted):
	 *                                  chartType, data (array — the table editor's
	 *                                  columns and rows), labels, datasets, colors,
	 *                                  showLegend, showGrid, beginAtZero,
	 *                                  animateOnScroll, chartHeight (int), title,
	 *                                  borderWidth (int).
	 *
	 * @return string
	 */
	public static function build_shell( array $raw ): string {
		$chart_type = (string) ( $raw['chartType'] ?? 'bar' );
		if ( ! self::is_valid_type( $chart_type ) ) {
			$chart_type = 'bar';
		}

		$show_legend  = 'on' === (string) ( $raw['showLegend'] ?? 'on' );
		$show_grid    = 'on' === (string) ( $raw['showGrid'] ?? 'on' );
		$begin_zero   = 'on' === (string) ( $raw['beginAtZero'] ?? 'on' );
		$animate      = 'on' === (string) ( $raw['animateOnScroll'] ?? 'on' );
		$chart_height = (int) ( $raw['chartHeight'] ?? 300 );
		$title        = (string) ( $raw['title'] ?? '' );
		$border_width = (int) ( $raw['borderWidth'] ?? 2 );

		$colors = self::split_lines( (string) ( $raw['colors'] ?? '' ) );

		$table  = is_array( $raw['data'] ?? null ) ? $raw['data'] : array();
		$parsed = self::parse_table( $table, $chart_type, $colors, $border_width );

		$labels   = $parsed['labels'];
		$datasets = $parsed['datasets'];

		// The table is what a chart is authored with now. Charts saved before it existed
		// carry their two textareas instead, and keep rendering from them: the module
		// ships no default table, so nothing is merged in front of them.
		if ( count( $datasets ) === 0 ) {
			$labels   = self::split_lines( (string) ( $raw['labels'] ?? '' ) );
			$datasets = self::parse_datasets( (string) ( $raw['datasets'] ?? '' ), $colors, $chart_type, $border_width );
		}

		// An area chart is a filled line, in both readings of the data. Doing it here rather
		// than in either parser means a chart authored before the table existed becomes an
		// area chart too when its type is switched.
		if ( 'area' === $chart_type ) {
			foreach ( $datasets as $index => $dataset ) {
				$datasets[ $index ]['fill'] = 'origin';
			}
		}

		$options = array(
			'responsive'          => true,
			'maintainAspectRatio' => false,
			'plugins'             => array(
				'legend' => array( 'display' => $show_legend ),
				'title'  => array(
					'display' => '' !== $title,
					'text'    => $title,
				),
			),
		);

		$scales = self::build_scales( $chart_type, $show_grid, $begin_zero );
		if ( array() !== $scales ) {
			$options['scales'] = $scales;
		}

		$config = array(
			// Chart.js has no `area` type: it is a line whose datasets are filled, which
			// `parse_table()` has already done.
			'type'    => 'area' === $chart_type ? 'line' : $chart_type,
			'data'    => array(
				'labels'   => $labels,
				'datasets' => $datasets,
			),
			'options' => $options,
		);

		$aria_label = '' !== $title ? $title : sprintf( '%s chart', $chart_type );

		return sprintf(
			'<div class="squad-charts" data-config=\'%1$s\' data-animate="%2$s"><div class="squad-charts__canvas-wrap" style="position:relative;height:%3$dpx"><canvas class="squad-charts__canvas" role="img" aria-label="%4$s"></canvas></div></div>',
			esc_attr( (string) wp_json_encode( $config ) ),
			$animate ? 'on' : 'off',
			$chart_height,
			esc_attr( $aria_label )
		);
	}

	/**
	 * Build the Chart.js `scales` block for a chart type.
	 *
	 * Pie and doughnut have no axes at all. Radar and polar area have one radial axis.
	 * Scatter and bubble plot two numbers against each other, so both axes are linear
	 * rather than one being a list of categories.
	 *
	 * @since 5.0.0
	 *
	 * @param string $chart_type One of TYPES.
	 * @param bool   $show_grid  Whether grid lines are drawn.
	 * @param bool   $begin_zero Whether the value axis starts at zero.
	 *
	 * @return array<string, mixed> Empty when the type has no axes.
	 */
	private static function build_scales( string $chart_type, bool $show_grid, bool $begin_zero ): array {
		$grid = array( 'display' => $show_grid );

		if ( in_array( $chart_type, array( 'pie', 'doughnut' ), true ) ) {
			return array();
		}

		if ( in_array( $chart_type, array( 'radar', 'polarArea' ), true ) ) {
			return array(
				'r' => array(
					'beginAtZero' => $begin_zero,
					'grid'        => $grid,
				),
			);
		}

		if ( in_array( $chart_type, array( 'scatter', 'bubble' ), true ) ) {
			return array(
				'x' => array(
					'type' => 'linear',
					'grid' => $grid,
				),
				'y' => array(
					'type'        => 'linear',
					'beginAtZero' => $begin_zero,
					'grid'        => $grid,
				),
			);
		}

		return array(
			'y' => array(
				'beginAtZero' => $begin_zero,
				'grid'        => $grid,
			),
			'x' => array(
				'grid' => $grid,
			),
		);
	}
}
