# Queue Management System

A simple, elegant queue management system built with vanilla PHP, perfect for retail stores, service centers, or any business that needs to manage customer queues efficiently.

## Features

### Customer-Facing
- Simple Registration: Customers can join the queue with name, phone, and service type
- Real-time Queue Display: Live view of current queue status
- Position Tracking: Shows queue position and estimated wait time
- Responsive Design: Works on desktops, tablets, and mobile devices

### Admin Panel
- Queue Management: View all customers in real-time
- Status Control: Mark customers as "serving" or "completed"
- Queue Operations: Call next customer, remove customers, clear completed
- Live Statistics: Shows waiting count, currently serving, and averages

### Technical Features
- Real-time Updates: AJAX polling for live synchronization
- Database-Driven: MySQL backend with proper queue management
- Position Management: Automatic reordering when customers are removed
- Error Handling: Comprehensive error handling and user feedback
- Security: Input validation and SQL injection protection

## Installation

### Requirements
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Steps
1. Download/Clone the files to your web server directory
2. Create the database:
   ```bash
   mysql -u root -p < database.sql
   ```
   Or manually run the SQL commands in database.sql

3. Configure database connection: Edit config/database.php and update these constants:
   ```php
   define('DB_HOST', 'localhost');     // Your database host
   define('DB_USER', 'your_username'); // Your database username
   define('DB_PASS', 'your_password'); // Your database password
   define('DB_NAME', 'queue_system');  // Database name
   ```

4. Set proper file permissions:
   ```bash
   chmod 755 *.php
   chmod 755 api/*.php
   chmod 755 config/*.php
   ```

5. Test the installation:
   - Visit http://yourdomain.com/index.php - Customer registration
   - Visit http://yourdomain.com/queue-display.php - Public queue display
   - Visit http://yourdomain.com/login.php - Admin login
   - Visit http://yourdomain.com/admin.php - Admin panel (requires login)

## File Structure
```
queue_management_system/
├── index.php              # Customer registration page
├── queue-display.php      # Public queue display
├── admin.php              # Admin management panel
├── login.php              # Login page
├── logout.php             # Logout script
├── change-password.php    # Change password page
├── print-ticket.php       # Ticket printing functionality
├── config/
│   ├── database.php       # Database configuration and classes
│   └── auth.php           # Authentication configuration
├── api/
│   ├── add-customer.php   # Add customer to queue
│   ├── get-queue.php      # Get current queue status
│   ├── update-status.php  # Update customer status
│   ├── remove-customer.php # Remove customer from queue
│   └── bulk-actions.php   # Bulk operations for queue management
├── css/
│   ├── styles.css         # Compiled CSS styles
│   ├── styles.css.map     # CSS source map
│   └── styles.scss        # SCSS source file
├── favicon.svg            # Site favicon
├── database.sql           # Database setup script
└── README.md              # This file
```

## Usage

### For Customers
1. Visit the main page (index.php)
2. Fill out the registration form with name, phone (optional), and service type
3. Click "Join Queue" to be added to the queue
4. Note your queue position and estimated wait time
5. Monitor the queue display to see when you're called

### For Staff (Admin Panel)
1. Access the admin panel (admin.php)
2. View real-time queue statistics and customer list
3. Use action buttons to:
   - Serve: Mark a customer as currently being served
   - Complete: Mark service as completed
   - Remove: Remove a customer from the queue
   - Call Next: Automatically serve the next waiting customer
   - Clear Completed: Remove all completed customers
   - Refresh: Manually refresh the queue view

### For Public Display
1. Open queue-display.php on a large screen/TV
2. Display shows:
   - Currently serving customer (highlighted)
   - List of waiting customers with positions
   - Estimated wait times
   - Auto-refreshes every 5 seconds

## Customization

### Styling
- Edit the SCSS file in the css directory (css/styles.scss) to customize colors, fonts, and layout
- Compile the SCSS to CSS after making changes
- Some inline styles may still exist in PHP files for page-specific styling

### Settings
- Modify estimated time per customer in the database settings table
- Adjust auto-refresh intervals in the JavaScript sections
- Change maximum queue size in api/add-customer.php

### Service Types
- Update service type options in index.php form
- Add/remove options as needed for your business

## API Endpoints
All API endpoints return JSON responses:

- POST /api/add-customer.php - Add new customer
- GET /api/get-queue.php - Get current queue
- POST /api/update-status.php - Update customer status
- POST /api/remove-customer.php - Remove customer
- POST /api/bulk-actions.php - Perform bulk operations on the queue

## Database Schema

### queue table
- id - Primary key
- name - Customer name
- phone - Phone number (optional)
- service_type - Type of service requested
- status - Current status (waiting/serving/completed)
- position - Queue position
- created_at - Registration timestamp
- updated_at - Last update timestamp

### settings table
- setting_name - Setting identifier
- setting_value - Setting value

## Troubleshooting

### Common Issues
#### Database connection errors:
- Check database credentials in config/database.php
- Ensure MySQL server is running
- Verify database exists and user has proper permissions

#### Queue not updating:
- Check browser console for JavaScript errors
- Verify API endpoints are accessible
- Check web server error logs

#### Positions not reordering:
- Check database constraints and foreign keys
- Verify the removeCustomer() method is working properly

### Performance Notes
- For high-traffic situations, consider implementing WebSockets instead of AJAX polling
- Add database indexes for better performance with large queue history
- Consider Redis caching for frequently accessed data

## Security Considerations
- Input validation is implemented but consider additional sanitization for production
- Add authentication for admin panel in production environments
- Use HTTPS in production
- Consider rate limiting for API endpoints
- Regularly backup the database

## License
This project is open source. Feel free to modify and adapt it for your specific needs.

## Support
For issues or questions:

- Check this README for common solutions
- Review the code comments for implementation details
- Test with the provided sample data
- Check PHP and MySQL error logs for debugging

Happy Queue Management! 🎯
