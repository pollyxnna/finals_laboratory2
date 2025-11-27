<?php

// Simple API endpoint for inventory products
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Database connection using SQLite
$db = new PDO('sqlite:' . __DIR__ . '/../database/inventory.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create table if not exists
$db->exec("CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_name TEXT NOT NULL,
    current_inventory INTEGER NOT NULL,
    avg_sales_per_week REAL NOT NULL,
    lead_time_days INTEGER NOT NULL,
    reorder_point INTEGER,
    status TEXT
)");

// Get request URI
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);

// Routes
if ($path === '/api/products' || $path === '/api/products/') {
    handleProducts($db);
} elseif ($path === '/api/seed' || $path === '/api/seed/') {
    seedDatabase($db);
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Not Found']);
}

function handleProducts($db) {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // Calculate reorder suggestions
        $stmt = $db->query("SELECT * FROM products ORDER BY id");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($products as &$product) {
            // Calculate reorder point: (avg_sales_per_week / 7) * lead_time_days + safety_stock
            $daily_sales = $product['avg_sales_per_week'] / 7;
            $lead_time_demand = $daily_sales * $product['lead_time_days'];
            $safety_stock = $daily_sales * 7; // 1 week safety stock
            $reorder_point = ceil($lead_time_demand + $safety_stock);
            
            $product['reorder_point'] = $reorder_point;
            
            // Determine status
            if ($product['current_inventory'] <= $reorder_point * 0.5) {
                $product['status'] = 'critical';
                $product['priority'] = 1;
            } elseif ($product['current_inventory'] <= $reorder_point) {
                $product['status'] = 'reorder_now';
                $product['priority'] = 2;
            } elseif ($product['current_inventory'] <= $reorder_point * 1.5) {
                $product['status'] = 'monitor';
                $product['priority'] = 3;
            } else {
                $product['status'] = 'sufficient';
                $product['priority'] = 4;
            }
            
            // Calculate days until stockout
            if ($daily_sales > 0) {
                $product['days_until_stockout'] = round($product['current_inventory'] / $daily_sales, 1);
            } else {
                $product['days_until_stockout'] = 999;
            }
            
            // Calculate recommended order quantity (Economic Order Quantity simplified)
            $weekly_demand = $product['avg_sales_per_week'];
            $product['recommended_order_qty'] = ceil($weekly_demand * 4); // 4 weeks supply
        }
        
        echo json_encode([
            'success' => true,
            'count' => count($products),
            'products' => $products
        ]);
    }
}

function seedDatabase($db) {
    // Clear existing data
    $db->exec("DELETE FROM products");
    
    // Product categories and names
    $categories = [
        'Electronics' => ['Laptop', 'Smartphone', 'Tablet', 'Monitor', 'Keyboard', 'Mouse', 'Headphones', 'Webcam', 'Speaker', 'Charger'],
        'Furniture' => ['Office Chair', 'Desk', 'Cabinet', 'Bookshelf', 'Table', 'Lamp', 'Drawer', 'Sofa', 'Stool', 'Stand'],
        'Office Supplies' => ['Printer Paper', 'Pens', 'Notebooks', 'Folders', 'Stapler', 'Tape', 'Scissors', 'Markers', 'Post-it Notes', 'Envelopes'],
        'Cleaning' => ['Sanitizer', 'Wipes', 'Detergent', 'Mop', 'Broom', 'Trash Bags', 'Gloves', 'Spray', 'Sponge', 'Tissue'],
        'Food & Beverage' => ['Coffee', 'Tea', 'Water Bottles', 'Snacks', 'Sugar', 'Creamer', 'Cups', 'Plates', 'Utensils', 'Napkins'],
        'Hardware' => ['Screws', 'Nails', 'Hammer', 'Drill', 'Wrench', 'Pliers', 'Tape Measure', 'Level', 'Saw', 'Screwdriver'],
        'Clothing' => ['T-Shirts', 'Jackets', 'Pants', 'Shoes', 'Socks', 'Gloves', 'Hats', 'Uniforms', 'Aprons', 'Safety Vests'],
        'Medical' => ['Bandages', 'Thermometer', 'Masks', 'Gloves', 'Alcohol', 'Cotton', 'Gauze', 'First Aid Kit', 'Pills', 'Syringes'],
        'Automotive' => ['Oil', 'Filters', 'Tires', 'Batteries', 'Wipers', 'Coolant', 'Brake Pads', 'Spark Plugs', 'Belts', 'Fuses'],
        'Garden' => ['Seeds', 'Fertilizer', 'Pots', 'Soil', 'Hose', 'Sprinkler', 'Rake', 'Shovel', 'Pruner', 'Gloves'],
        'Sports' => ['Balls', 'Bats', 'Rackets', 'Nets', 'Goals', 'Pads', 'Helmets', 'Shoes', 'Bags', 'Water Bottles'],
        'Toys' => ['Building Blocks', 'Dolls', 'Cars', 'Puzzles', 'Board Games', 'Action Figures', 'Stuffed Animals', 'Art Supplies', 'Remote Control Cars', 'Play-Doh']
    ];
    
    $brands = ['Pro', 'Elite', 'Premium', 'Standard', 'Basic', 'Deluxe', 'Ultra', 'Max', 'Plus', 'Classic'];
    $models = ['A', 'B', 'C', 'X', 'Y', 'Z', '100', '200', '300', '500'];
    
    $stmt = $db->prepare("INSERT INTO products (product_name, current_inventory, avg_sales_per_week, lead_time_days) VALUES (?, ?, ?, ?)");
    
    $count = 0;
    foreach ($categories as $category => $items) {
        foreach ($items as $item) {
            for ($i = 0; $i < 2; $i++) {
                $brand = $brands[array_rand($brands)];
                $model = $models[array_rand($models)];
                $product_name = "$brand $item $model";
                
                // Generate realistic inventory data
                $avg_sales = rand(5, 100);
                $lead_time = rand(3, 21); // 3-21 days
                $weeks_of_stock = rand(1, 8);
                $current_inventory = $avg_sales * $weeks_of_stock / 7 * rand(80, 120) / 100;
                
                $stmt->execute([
                    $product_name,
                    (int)$current_inventory,
                    $avg_sales,
                    $lead_time
                ]);
                
                $count++;
                if ($count >= 120) break 3;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'message' => "Seeded $count products successfully"
    ]);
}
