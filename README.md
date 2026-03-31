# Stock Inventory Management System

A comprehensive web-based stock inventory management system built with PHP and MySQL, featuring real-time tracking, order management, reporting, and user permissions.

## Features

### Core Functionality
- **Real-Time Inventory Tracking**: Monitor stock levels across multiple warehouses and locations
- **Order Management**: Handle purchase orders from suppliers and sales orders to customers
- **Barcode & RFID Support**: Basic integration for product identification
- **Warehouse Management**: Multi-location inventory with zones, aisles, shelves, and bins
- **Reporting & Analytics**: Comprehensive reports on sales, inventory, and profitability
- **User Management**: Role-based access control with customizable permissions

### Advanced Features
- **Demand Forecasting**: Historical data analysis for inventory planning
- **Low Stock Alerts**: Automatic notifications for reorder points
- **Expiry Tracking**: Monitor product expiration dates
- **Audit Trail**: Complete logging of all inventory movements
- **Bulk Operations**: Import/export functionality for products and data
- **Multi-Warehouse Support**: Manage inventory across multiple locations

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

## Installation

### 1. Database Setup

1. Start MAMP (or your preferred web server with MySQL)
2. Open phpMyAdmin or MySQL command line
3. Create a new database named `stock_inventory`
4. Import the `database.sql` file:
   ```bash
   mysql -u root -p stock_inventory < database.sql
   ```

### 2. Web Server Configuration

1. Place all files in your web server's document root
2. Ensure the following directories are writable:
   - `uploads/` (for file uploads)
   - Any log directories you create

### 3. Configuration

Update `config.php` with your database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'stock_inventory');
```

## Default Login

- **Username**: admin
- **Password**: password

## User Roles & Permissions

### Admin
- Full system access
- User management
- System configuration
- All reports and analytics

### Manager
- Order management
- Inventory adjustments
- Supplier management
- Most reports

### Staff
- Basic inventory viewing
- Order processing
- Limited reporting

### Viewer
- Read-only access
- Basic reports
- No modifications allowed

## API Endpoints

### Real-time Updates
```
GET /api/check_updates.php
```
Returns JSON with low stock alerts, expiring products, and overdue orders.

## Database Schema

### Core Tables
- `users` - System users and authentication
- `products` - Product catalog with detailed information
- `categories` - Product categorization
- `suppliers` - Supplier information
- `customers` - Customer database
- `warehouses` - Storage locations
- `warehouse_zones` - Detailed location mapping

### Transaction Tables
- `purchase_orders` - Supplier purchase orders
- `purchase_order_items` - PO line items
- `sales_orders` - Customer sales orders
- `sales_order_items` - SO line items
- `stock_movements` - All inventory movements
- `inventory_adjustments` - Manual stock adjustments

### Reporting Tables
- `audit_log` - System activity logging
- `notifications` - User alerts and reminders
- `sales_forecast` - Demand forecasting data

## Key Workflows

### 1. Product Management
1. Create product with SKU, pricing, and reorder points
2. Set up initial inventory across warehouses
3. Configure barcode/RFID if available

### 2. Purchase Order Process
1. Create PO with supplier and items
2. Approve and send to supplier
3. Receive goods and update inventory
4. Process payments

### 3. Sales Order Process
1. Create customer order
2. Check inventory availability
3. Confirm and pick items
4. Ship and deliver
5. Process payments

### 4. Inventory Management
1. Monitor stock levels in real-time
2. Receive low stock alerts
3. Generate purchase orders automatically
4. Track all movements with audit trail

## Security Features

- Password hashing with bcrypt
- Session-based authentication
- Role-based access control
- SQL injection prevention
- XSS protection
- Audit logging for all changes

## Reporting Capabilities

### Available Reports
- Inventory summary and valuation
- Sales performance by period
- Purchase analysis
- Profit & loss statements
- Stock turnover analysis
- Supplier performance
- Low stock alerts
- Expiring products

### Export Options
- CSV format for all reports
- Date range filtering
- Custom report parameters

## Future Enhancements

- Mobile app integration
- Advanced forecasting algorithms
- Integration with e-commerce platforms
- Automated reorder system
- Advanced analytics dashboard
- Multi-language support
- API for third-party integrations

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Check database credentials in `config.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **Permission Denied**
   - Check user role and permissions
   - Ensure user account is active
   - Review audit logs for access attempts

3. **Slow Performance**
   - Optimize database queries
   - Add proper indexes
   - Consider caching for reports

## Support

For technical support or feature requests, please check the system logs and database for error details.

## License

This project is provided as-is for educational and commercial use.