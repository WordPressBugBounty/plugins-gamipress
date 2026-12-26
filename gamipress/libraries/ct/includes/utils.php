<?php
/**
 * CT Utilities
 *
 * @since 1.0.0
 */
// Exit if accessed directly
defined( 'ABSPATH' ) || exit;

/**
 * Helper function to generate a WHERE from a CT Query
 *
 * @since 1.0.0
 *
 * @param array     $query_vars         The query vars
 * @param string    $field_id           The field id
 * @param string    $table_field        The table field key
 * @param string    $field_type         The field type (string|integer)
 * @param string    $single_operator    The single operator (=|!=)
 * @param string    $array_operator     The array operator (IN|NOT IN)
 *
 * @return string
 */
function ct_build_where( $query_vars, $field_id, $table_field = '', $field_type = 'string', $single_operator = '=', $array_operator = 'IN' ) {

    global $ct_table;

    $table_name = $ct_table->db->table_name;

    $where = '';

    // Backward compatibility for ct_build_where( $query_vars, $field_id, $field_type )
    if( in_array( $table_field, array( 'string', 'integer', 'text', 'int' ) ) )
        $table_field = $field_id;

    // Shorthand
    $qv = $query_vars;

    // Type
    if( isset( $qv[$field_id] ) && ! empty( $qv[$field_id] ) ) {

        if( is_array( $qv[$field_id] ) ) {
            // Multiples values

            if( $field_type === 'string' || $field_type === 'text' ) {

                // Sanitize
                $value = array_map( 'esc_sql', $qv[$field_id] );

                // Join values by a comma-separated list of strings
                $value = "'" . implode( "', '", $value ) . "'";
                $where .= " AND {$table_name}.{$table_field} {$array_operator} ( {$value} )";

            } else if( $field_type === 'integer' || $field_type === 'int' ) {

                // Sanitize
                $value = array_map( 'absint', $qv[$field_id] );

                // Join values by a comma-separated list of integers
                $value = "'" . implode( ", ", $value ) . "'";
                $where .= " AND {$table_name}.{$table_field} {$array_operator} ( {$value} )";

            }
        } else {
            // Single value

            if( $field_type === 'string' || $field_type === 'text' ) {

                $value = esc_sql( $qv[$field_id] );
                $where .= " AND {$table_name}.{$table_field} {$single_operator} '{$value}'";

            } else if( $field_type === 'integer' || $field_type === 'int' ) {

                $value = absint( $qv[$field_id] );
                $where .= " AND {$table_name}.{$table_field} {$single_operator} {$value}";

            }
        }

    }

    return $where;

}

/**
 * Helper function to clone an item metas
 *
 * @since 1.0.0
 *
 * @param string    $table              The custom table name
 * @param int       $old_id             The item id to get the metas from
 * @param int       $new_id             The item id to add the metas
 * @param array    $excluded_meta_keys  Array with meta keys to exclude
 */
function ct_clone_item_metas( $table, $old_id, $new_id, $excluded_meta_keys = array() ) {

    global $wpdb;

    $old_id   = absint( $old_id );
    $new_id   = absint( $new_id );
    $ct_table = ct_setup_table( $table );

    if ( ! $ct_table || ! $ct_table->meta ) {
        ct_reset_setup_table();
        return;
    }

    $meta_table_name = $ct_table->meta->db->table_name;

    // Get all item metas
    $item_metas = $wpdb->get_results(
        $wpdb->prepare(
            'SELECT meta_key, meta_value FROM %i WHERE id = %d',
            $meta_table_name,
            $old_id
        ),
        ARRAY_A
    );

    if ( ! empty( $item_metas ) ) {
        foreach( $item_metas as $item_meta ) {

            $meta_key = $item_meta['meta_key'];

            if( in_array( $meta_key, $excluded_meta_keys ) ) {
                continue;
            }

            /**
             * Filter to exclude a meta on clone this item
             * $table: table name
             * $meta_key: The meta key
             *
             * @since  1.0.0
             *
             * @param bool $exclude
             *
             * @return bool
             */
            $exclude = apply_filters( "ct_clone_{$table}_meta_{$meta_key}_excluded", false );

            // Skip if meta gets excluded on clone
            if( $exclude ) {
                continue;
            }

            // Replace metas with old IDs with the new ones
            $meta_value = $item_meta['meta_value'];

            $wpdb->insert(
                $meta_table_name,
                array(
                    'id'         => $new_id,
                    'meta_key'   => $meta_key,
                    'meta_value' => $meta_value,
                ),
                array( '%d', '%s', '%s' )
            );
        }
    }

    ct_reset_setup_table();

}