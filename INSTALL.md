# Installation Instructions

## Automatic Installation (Recommended)

### Using the Package Script

1. **Package the plugin:**
   ```bash
   cd animal-sponsorship
   chmod +x package.sh
   ./package.sh
   ```

2. **Upload to WordPress:**
   - Go to WordPress Admin → Plugins → Add New
   - Click "Upload Plugin"
   - Choose `dist/animal-sponsorship-latest.zip`
   - Click "Install Now" and then "Activate"

## Manual Installation

### Method 1: Upload via WordPress Admin

1. **Download or create the plugin zip:**
   - If you have the zip file, skip to step 2
   - Otherwise, manually zip the entire `animal-sponsorship` folder

2. **Upload to WordPress:**
   - Go to WordPress Admin → Plugins → Add New
   - Click "Upload Plugin"
   - Select your zip file
   - Click "Install Now" and then "Activate"

### Method 2: FTP/File Manager Upload

1. **Upload files:**
   - Upload the entire `animal-sponsorship` folder to `/wp-content/plugins/`
   - Ensure the main file is at `/wp-content/plugins/animal-sponsorship/animal-sponsorship.php`

2. **Activate the plugin:**
   - Go to WordPress Admin → Plugins
   - Find "4H Animal Sponsorship" and click "Activate"

## Post-Installation Setup

### 1. Configure Basic Settings

Go to **Animals → Settings** and configure:

- **SWISH Phone Number:** Your Swedish mobile number for payments
- **Farm Name:** Your 4H farm name
- **Admin Email:** Email for notifications
- **Current Sponsorship Year:** Usually next year (e.g., 2025)

### 2. Add Your First Animal

1. Go to **Animals → Add New**
2. Fill in the animal details:
   - Name and description
   - Species
   - Birth date (age will be calculated automatically)
   - Sponsorship price
   - Upload a photo
3. Publish the animal

### 3. Display Animals on Your Website

Add one of these shortcodes to any page or post:

**Show all animals:**
```
[animal_sponsorship_list]
```

**Show animals for a specific year:**
```
[animal_sponsorship_list year="2025"]
```

**Show only available animals:**
```
[animal_sponsorship_list show_sponsored="no"]
```

### 4. Access the Overview Page

The plugin automatically creates an overview page at:
- `yourdomain.com/animals/` - Current year
- `yourdomain.com/animals/?year=2025` - Specific year

## Requirements

- **WordPress:** 5.0 or higher
- **PHP:** 7.4 or higher
- **MySQL:** 5.6 or higher
- **SWISH Account:** For payment processing in Sweden

## Troubleshooting

### Plugin Won't Activate
- Check that all files were uploaded correctly
- Verify PHP version meets requirements
- Check error logs for specific issues

### Animals Not Displaying
- Ensure animals are published (not draft)
- Check shortcode syntax
- Clear any caching plugins

### SWISH Payments Not Working
- Verify your SWISH phone number is correct
- Test QR codes with the SWISH app
- Ensure website uses HTTPS

### Permissions Issues
- Set file permissions to 644 for PHP files
- Set directory permissions to 755
- Ensure WordPress can write to uploads directory

## Getting Help

If you encounter issues:

1. Check the WordPress error logs
2. Ensure all requirements are met
3. Try deactivating other plugins temporarily
4. Contact support with:
   - WordPress version
   - PHP version
   - Error messages
   - Steps to reproduce the issue

## Next Steps

After installation:
1. Configure your SWISH payment details
2. Add your animals
3. Test the sponsorship process
4. Customize the appearance if needed
5. Set up your sponsorship year management

For detailed usage instructions, see the main README.md file.