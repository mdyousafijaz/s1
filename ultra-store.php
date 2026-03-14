<?php
/**
 * Plugin Name: Ultra-Retail E-Commerce Ecosystem
 * Plugin URI:  https://example.com/ultra-store
 * Description: A standalone, high-performance Online Store Plugin using ONLY native WP technologies (PHP, MySQL, jQuery, CSS3).
 * Version:     1.0.0
 * Author:      Sikandar Hayat Baba
 * Author URI:  https://example.com
 * Text Domain: ultra-store
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Direct access prevention
}

// =========================================================================
// PHASE 2 & 3: DATABASE SCHEMA & AUTOMATIC ZERO-TOUCH SETUP
// =========================================================================

register_activation_hook( __FILE__, 'ultra_store_activate' );

function ultra_store_activate() {
    global $wpdb;
    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );

    $charset_collate = $wpdb->get_charset_collate();

    // 1. Products Table
    $table_products = $wpdb->prefix . 'store_products';
    $sql_products = "CREATE TABLE $table_products (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        name varchar(255) NOT NULL,
        sku varchar(100) NOT NULL,
        price decimal(10,2) NOT NULL,
        sale_price decimal(10,2) DEFAULT NULL,
        stock int(11) NOT NULL DEFAULT 0,
        category_id int(11) DEFAULT NULL,
        attributes longtext DEFAULT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY sku (sku)
    ) $charset_collate;";

    // 2. Orders Table
    $table_orders = $wpdb->prefix . 'store_orders';
    $sql_orders = "CREATE TABLE $table_orders (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        customer_id bigint(20) NOT NULL,
        total_price decimal(10,2) NOT NULL,
        tax decimal(10,2) DEFAULT 0,
        status varchar(50) NOT NULL DEFAULT 'Pending',
        payment_method varchar(100) DEFAULT NULL,
        date datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // 3. Order Items Table
    $table_order_items = $wpdb->prefix . 'store_order_items';
    $sql_order_items = "CREATE TABLE $table_order_items (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        order_id bigint(20) NOT NULL,
        product_id bigint(20) NOT NULL,
        qty int(11) NOT NULL,
        price decimal(10,2) NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // 4. Customers Table (CRM)
    $table_customers = $wpdb->prefix . 'store_customers';
    $sql_customers = "CREATE TABLE $table_customers (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        user_id bigint(20) NOT NULL,
        phone varchar(50) DEFAULT NULL,
        address text DEFAULT NULL,
        loyalty_points int(11) DEFAULT 0,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // Execute Schema Creation
    dbDelta( $sql_products );
    dbDelta( $sql_orders );
    dbDelta( $sql_order_items );
    dbDelta( $sql_customers );

    // 5. Zero-Touch Setup: Create Dedicated Store Page
    $page_slug = 'store-dashboard';
    $page_check = get_page_by_path( $page_slug );
    
    if ( ! isset( $page_check->ID ) ) {
        wp_insert_post( array(
            'post_title'     => 'Store Dashboard',
            'post_name'      => $page_slug,
            'post_content'   => '[ultra_store_dashboard]',
            'post_status'    => 'publish',
            'post_type'      => 'page',
            'comment_status' => 'closed',
            'ping_status'    => 'closed',
        ) );
    }
}

// =========================================================================
// PHASE 4: STANDALONE FRONTEND DASHBOARD (THE "APP" SHELL)
// =========================================================================

add_action( 'template_redirect', 'ultra_store_app_shell' );

function ultra_store_app_shell() {
    if ( is_page( 'store-dashboard' ) ) {
        // Bypass the active theme entirely by rendering custom HTML and exiting
        ultra_store_render_app_html();
        exit;
    }
}

// Fallback shortcode logic (if template_redirect was bypassed for any reason)
add_shortcode( 'ultra_store_dashboard', 'ultra_store_dashboard_shortcode' );
function ultra_store_dashboard_shortcode() {
    return "<p>App loading failed. Please ensure the permalink setup allows the template redirect to take effect.</p>";
}

// =========================================================================
// UI/UX DESIGN (GLASSMORPHISM, HTML5, CSS3, JQUERY)
// =========================================================================

function ultra_store_render_app_html() {
    $ajax_url = admin_url( 'admin-ajax.php' );
    $nonce    = wp_create_nonce( 'ultra_store_nonce' );
    ?>
    <!DOCTYPE html>
    <html <?php language_attributes(); ?>>
    <head>
        <meta charset="<?php bloginfo( 'charset' ); ?>">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Ultra-Retail Management Dashboard</title>
        
        <!-- Native Web Tech & Dependencies -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
        <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        
        <style>
            :root {
                --primary: #6366f1;
                --primary-hover: #4f46e5;
                --bg-gradient-start: #e0e7ff;
                --bg-gradient-end: #f3f4f6;
                --glass-bg: rgba(255, 255, 255, 0.65);
                --glass-border: rgba(255, 255, 255, 0.4);
                --text-main: #1f2937;
                --text-muted: #6b7280;
            }
            body {
                margin: 0;
                font-family: 'Inter', sans-serif;
                background: linear-gradient(135deg, var(--bg-gradient-start) 0%, var(--bg-gradient-end) 100%);
                color: var(--text-main);
                display: flex;
                height: 100vh;
                overflow: hidden;
            }
            /* Sidebar Styling */
            .sidebar {
                width: 250px;
                background: var(--glass-bg);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                border-right: 1px solid var(--glass-border);
                padding: 2rem 1rem;
                display: flex;
                flex-direction: column;
                box-shadow: 4px 0 15px rgba(0,0,0,0.03);
            }
            .sidebar-logo {
                font-weight: 800;
                font-size: 1.4rem;
                margin-bottom: 2.5rem;
                color: var(--primary);
                text-align: center;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            .nav-link {
                padding: 0.85rem 1rem;
                margin: 0.25rem 0;
                border-radius: 10px;
                color: var(--text-main);
                text-decoration: none;
                font-weight: 500;
                transition: all 0.3s ease;
                cursor: pointer;
                display: flex;
                align-items: center;
            }
            .nav-link i {
                width: 24px;
                margin-right: 10px;
                font-size: 1.1rem;
            }
            .nav-link:hover, .nav-link.active {
                background: var(--primary);
                color: white;
                box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
            }
            /* Main Content Structure */
            .main-content {
                flex: 1;
                padding: 2.5rem;
                overflow-y: auto;
            }
            .glass-panel {
                background: var(--glass-bg);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                border: 1px solid var(--glass-border);
                border-radius: 16px;
                padding: 2rem;
                box-shadow: 0 10px 30px rgba(0,0,0,0.04);
                margin-bottom: 2rem;
                animation: fadeIn 0.4s ease forwards;
            }
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .top-metrics {
                display: flex;
                gap: 1.5rem;
                margin-top: 1.5rem;
            }
            .metric-card {
                flex: 1;
                background: var(--glass-bg);
                backdrop-filter: blur(16px);
                border: 1px solid var(--glass-border);
                padding: 1.5rem;
                border-radius: 16px;
                text-align: center;
            }
            .metric-card h4 { margin: 0; color: var(--text-muted); font-size: 0.9rem; font-weight: 600; }
            .metric-card h2 { margin: 10px 0 0; color: var(--primary); font-size: 2rem; }
            .btn {
                background: var(--primary);
                color: white;
                border: none;
                padding: 0.6rem 1.2rem;
                border-radius: 8px;
                cursor: pointer;
                font-weight: 500;
                transition: background 0.2s;
            }
            .btn:hover { background: var(--primary-hover); }
            .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;}
            
            /* DataTables Overrides */
            table.dataTable { border-collapse: collapse; margin-top: 1rem; width: 100%; }
            table.dataTable thead th { border-bottom: 2px solid #e5e7eb; color: var(--text-muted); padding: 12px; }
            table.dataTable tbody tr { background: transparent !important; border-bottom: 1px solid #e5e7eb; }
            table.dataTable tbody td { padding: 12px; }
            
            /* Footer */
            .branding-footer {
                margin-top: auto;
                text-align: center;
                padding: 1rem;
                font-size: 0.8rem;
                color: var(--text-muted);
                line-height: 1.5;
            }
            
            /* Views Management */
            .view-section { display: none; }
            .view-section.active { display: block; }

        </style>
    </head>
    <body>

        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="sidebar-logo"><i class="fa-solid fa-store" style="margin-right:8px;"></i> Ultra-Retail</div>
            <a class="nav-link active" data-target="dashboard"><i class="fa-solid fa-chart-pie"></i> Dashboard</a>
            <a class="nav-link" data-target="products"><i class="fa-solid fa-box-open"></i> Inventory</a>
            <a class="nav-link" data-target="orders"><i class="fa-solid fa-shopping-cart"></i> Orders</a>
            <a class="nav-link" data-target="crm"><i class="fa-solid fa-users"></i> CRM</a>
            <a class="nav-link" data-target="settings"><i class="fa-solid fa-cog"></i> Settings</a>
            
            <!-- MANDATORY BRANDING FOOTER -->
            <div class="branding-footer">
                Built with Native WP<br>
                <strong style="color:var(--text-main);">Designed and Developed by Sikandar Hayat Baba</strong>
            </div>
        </div>

        <!-- MAIN DASHBOARD CONTENT -->
        <div class="main-content">
            
            <!-- Dash View -->
            <div id="dashboard" class="glass-panel view-section active">
                <div class="header-flex">
                    <h3 style="margin:0;">Business Overview</h3>
                </div>
                <div class="top-metrics">
                    <div class="metric-card">
                        <h4>Total Revenue</h4>
                        <h2 id="metric-revenue">$0.00</h2>
                    </div>
                    <div class="metric-card">
                        <h4>Pending Orders</h4>
                        <h2 id="metric-orders">0</h2>
                    </div>
                    <div class="metric-card">
                        <h4>Low Stock SKUs</h4>
                        <h2 id="metric-stock">0</h2>
                    </div>
                </div>
            </div>

            <!-- Products View -->
            <div id="products" class="glass-panel view-section">
                <div class="header-flex">
                    <h3 style="margin:0;">Inventory & Warehousing</h3>
                    <button class="btn" onclick="openProductModal()"><i class="fa-solid fa-plus"></i> New SKU</button>
                </div>
                <table id="productsTable" class="display">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>SKU</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- Orders View -->
            <div id="orders" class="glass-panel view-section">
                <div class="header-flex">
                    <h3 style="margin:0;">Order Lifecycle</h3>
                </div>
                <table id="ordersTable" class="display">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Customer ID</th>
                            <th>Total Price</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Controls</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            
            <!-- CRM View -->
            <div id="crm" class="glass-panel view-section">
                <div class="header-flex">
                    <h3 style="margin:0;">Customer Intelligence & CLV</h3>
                </div>
                <table id="customersTable" class="display">
                    <thead>
                        <tr>
                            <th>Cust ID</th>
                            <th>WP User ID</th>
                            <th>Phone</th>
                            <th>Loyalty Points</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            
        </div>

        <script>
        // ---------------------------------------------------------
        // FRONTEND LOGIC (AJAX & UI Interaction Setup)
        // ---------------------------------------------------------
        $(document).ready(function() {
            
            // SPA Navigation Routing
            $('.nav-link').click(function() {
                $('.nav-link').removeClass('active');
                $(this).addClass('active');
                
                let target = $(this).data('target');
                $('.view-section').removeClass('active');
                $('#' + target).addClass('active');
            });

            // Initialize DataTables
            $('#productsTable').DataTable();
            $('#ordersTable').DataTable();
            $('#customersTable').DataTable();

            // Fetch initial data (Example: Polling orders)
            // fetchStoreData();
        });

        const storeAjaxContext = {
            url: '<?php echo esc_url($ajax_url); ?>',
            nonce: '<?php echo esc_js($nonce); ?>'
        };

        function updateOrderStatus(orderId, newStatus) {
            $.ajax({
                type: "POST",
                url: storeAjaxContext.url,
                data: {
                    action: 'ultra_store_update_order',
                    order_id: orderId,
                    status: newStatus,
                    _ajax_nonce: storeAjaxContext.nonce
                },
                success: function(res) {
                    if(res.success) {
                        alert('Status changed to: ' + newStatus);
                        // Trigger DataTables reload logic here in prod
                    } else {
                        alert('Error: ' + res.data);
                    }
                }
            });
        }
        
        function openProductModal() {
            alert('Admin Form UI for Adding Product details, invoking wp_ajax_ultra_store_add_product.');
        }
        </script>
    </body>
    </html>
    <?php
}

// =========================================================================
// PHASE 5: SECURITY & AJAX HANDLERS (CRUD Operations)
// =========================================================================

/**
 * Handle Add Product AJAX
 */
add_action( 'wp_ajax_ultra_store_add_product', 'ultra_store_ajax_add_product' );
function ultra_store_ajax_add_product() {
    check_ajax_referer( 'ultra_store_nonce' );

    // Roles and Permissions Check
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Permission Denied - Requires Manager Role' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'store_products';
    
    // Security & Sanitization
    $name  = sanitize_text_field( $_POST['name'] );
    $sku   = sanitize_text_field( $_POST['sku'] );
    $price = floatval( $_POST['price'] );
    $stock = intval( $_POST['stock'] );

    $result = $wpdb->insert( 
        $table, 
        array( 'name' => $name, 'sku' => $sku, 'price' => $price, 'stock' => $stock ),
        array( '%s', '%s', '%f', '%d' )
    );

    if ( $result ) {
        wp_send_json_success( 'Product added securely.' );
    } else {
        wp_send_json_error( 'DB Error: ' . $wpdb->last_error );
    }
}

/**
 * Handle Update Order Status AJAX
 */
add_action( 'wp_ajax_ultra_store_update_order', 'ultra_store_ajax_update_order' );
function ultra_store_ajax_update_order() {
    check_ajax_referer( 'ultra_store_nonce' );

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error( 'Permission Denied' );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'store_orders';
    
    $order_id = intval( $_POST['order_id'] );
    $status   = sanitize_text_field( $_POST['status'] );

    $updated = $wpdb->update( 
        $table, 
        array( 'status' => $status ), 
        array( 'id' => $order_id ), 
        array( '%s' ), 
        array( '%d' ) 
    );

    if ( $updated !== false ) {
        wp_send_json_success( 'Order lifecycle status updated.' );
    } else {
        wp_send_json_error( 'Failed to update order.' );
    }
}

/**
 * Get Data (Example: Orders View)
 */
add_action( 'wp_ajax_ultra_store_get_orders', 'ultra_store_ajax_get_orders' );
function ultra_store_ajax_get_orders() {
    check_ajax_referer( 'ultra_store_nonce' );

    global $wpdb;
    // Security: esc_sql used for explicit instruction adherence, though prepare() is preferred.
    $table = esc_sql( $wpdb->prefix . 'store_orders' );
    $orders = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY date DESC LIMIT 100" );

    wp_send_json_success( $orders );
}
