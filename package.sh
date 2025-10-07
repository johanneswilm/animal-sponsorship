#!/bin/bash

# Animal Sponsorship WordPress Plugin Packaging Script
# This script creates a distributable WordPress plugin zip file

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Script configuration
PLUGIN_NAME="animal-sponsorship"
PLUGIN_VERSION=$(grep "Version:" animal-sponsorship.php | sed 's/.*Version: *//' | sed 's/ .*//')
BUILD_DIR="build"
DIST_DIR="dist"
EXCLUDE_FILE=".packageignore"

echo -e "${BLUE}🐾 Animal Sponsorship Plugin Packager${NC}"
echo -e "${BLUE}======================================${NC}"
echo ""

# Check if we're in the right directory
if [ ! -f "animal-sponsorship.php" ]; then
    echo -e "${RED}❌ Error: animal-sponsorship.php not found!${NC}"
    echo -e "${YELLOW}Please run this script from the plugin root directory.${NC}"
    exit 1
fi

# Get version from plugin file
if [ -z "$PLUGIN_VERSION" ]; then
    PLUGIN_VERSION="1.0.0"
    echo -e "${YELLOW}⚠️  Warning: Could not detect version, using default: $PLUGIN_VERSION${NC}"
else
    echo -e "${GREEN}📋 Plugin Version: $PLUGIN_VERSION${NC}"
fi

# Create build and dist directories
echo -e "${BLUE}📁 Creating build directories...${NC}"
rm -rf "$BUILD_DIR" "$DIST_DIR"
mkdir -p "$BUILD_DIR" "$DIST_DIR"

# Copy plugin files to build directory
echo -e "${BLUE}📦 Copying plugin files...${NC}"
cp -R . "$BUILD_DIR/$PLUGIN_NAME/"

# Change to build directory
cd "$BUILD_DIR/$PLUGIN_NAME"

# Create default exclude patterns if .packageignore doesn't exist
if [ ! -f "$EXCLUDE_FILE" ]; then
    echo -e "${YELLOW}📝 Creating default .packageignore file...${NC}"
    cat > "$EXCLUDE_FILE" << EOF
# Version control
.git/
.gitignore
.gitattributes

# Build files
build/
dist/
node_modules/
*.log
*.tmp

# Development files
.packageignore
package.sh
*.md
.vscode/
.idea/
*.sublime-*

# OS files
.DS_Store
Thumbs.db
*.swp
*.swo
*~

# Backup files
*.bak
*.backup
*.orig

# Test files
tests/
test/
spec/
*.test.php

# Documentation (keep README.md)
docs/
documentation/

# Temporary files
tmp/
temp/
cache/
EOF
fi

# Remove excluded files and directories
echo -e "${BLUE}🧹 Cleaning up excluded files...${NC}"
while IFS= read -r pattern; do
    # Skip empty lines and comments
    [[ -z "$pattern" || "$pattern" == \#* ]] && continue
    
    # Remove files/directories matching pattern
    if [[ "$pattern" == */ ]]; then
        # Directory pattern
        find . -type d -name "${pattern%/}" -exec rm -rf {} + 2>/dev/null || true
    else
        # File pattern
        find . -name "$pattern" -delete 2>/dev/null || true
    fi
done < "$EXCLUDE_FILE"

# Remove the exclude file itself
rm -f "$EXCLUDE_FILE"

# Create language .mo files from .po files if msgfmt is available
if command -v msgfmt >/dev/null 2>&1; then
    echo -e "${BLUE}🌍 Compiling translation files...${NC}"
    for po_file in languages/*.po; do
        if [ -f "$po_file" ]; then
            mo_file="${po_file%.po}.mo"
            msgfmt "$po_file" -o "$mo_file"
            echo -e "${GREEN}  ✓ Compiled $(basename "$po_file") → $(basename "$mo_file")${NC}"
        fi
    done
else
    echo -e "${YELLOW}⚠️  msgfmt not found. Skipping translation compilation.${NC}"
    echo -e "${YELLOW}   Install gettext package to compile .po files to .mo files.${NC}"
fi

# Minify CSS files if available (optional)
if command -v csso >/dev/null 2>&1; then
    echo -e "${BLUE}🎨 Minifying CSS files...${NC}"
    find assets/css -name "*.css" -not -name "*.min.css" | while read css_file; do
        min_file="${css_file%.css}.min.css"
        csso "$css_file" --output "$min_file"
        echo -e "${GREEN}  ✓ Minified $(basename "$css_file")${NC}"
    done
fi

# Minify JavaScript files if available (optional)
if command -v uglifyjs >/dev/null 2>&1; then
    echo -e "${BLUE}⚡ Minifying JavaScript files...${NC}"
    find assets/js -name "*.js" -not -name "*.min.js" | while read js_file; do
        min_file="${js_file%.js}.min.js"
        uglifyjs "$js_file" --compress --mangle --output "$min_file"
        echo -e "${GREEN}  ✓ Minified $(basename "$js_file")${NC}"
    done
fi

# Set proper file permissions
echo -e "${BLUE}🔒 Setting file permissions...${NC}"
find . -type f -name "*.php" -exec chmod 644 {} \;
find . -type f -name "*.css" -exec chmod 644 {} \;
find . -type f -name "*.js" -exec chmod 644 {} \;
find . -type f -name "*.po" -exec chmod 644 {} \;
find . -type f -name "*.mo" -exec chmod 644 {} \;
find . -type f -name "*.txt" -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;

# Go back to project root
cd ../../

# Create the zip file
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
ZIP_FILE="$DIST_DIR/${PLUGIN_NAME}-v${PLUGIN_VERSION}-${TIMESTAMP}.zip"
ZIP_FILE_LATEST="$DIST_DIR/${PLUGIN_NAME}-latest.zip"

echo -e "${BLUE}📦 Creating plugin package...${NC}"
cd "$BUILD_DIR"
zip -r "../$ZIP_FILE" "$PLUGIN_NAME/" -q

# Create a "latest" version without timestamp
cp "../$ZIP_FILE" "../$ZIP_FILE_LATEST"

cd ..

# Get file sizes
ZIP_SIZE=$(du -h "$ZIP_FILE" | cut -f1)
ZIP_SIZE_LATEST=$(du -h "$ZIP_FILE_LATEST" | cut -f1)

# Show results
echo ""
echo -e "${GREEN}✅ Plugin packaged successfully!${NC}"
echo ""
echo -e "${BLUE}📊 Package Information:${NC}"
echo -e "   Plugin Name: $PLUGIN_NAME"
echo -e "   Version: $PLUGIN_VERSION"
echo -e "   Build Date: $(date)"
echo ""
echo -e "${BLUE}📁 Files Created:${NC}"
echo -e "   📦 $ZIP_FILE ($ZIP_SIZE)"
echo -e "   📦 $ZIP_FILE_LATEST ($ZIP_SIZE_LATEST)"
echo ""
echo -e "${BLUE}🚀 Installation Instructions:${NC}"
echo -e "   1. Go to WordPress Admin → Plugins → Add New"
echo -e "   2. Click 'Upload Plugin'"
echo -e "   3. Choose: $ZIP_FILE_LATEST"
echo -e "   4. Click 'Install Now' and then 'Activate'"
echo ""

# Verify zip file integrity
if command -v unzip >/dev/null 2>&1; then
    echo -e "${BLUE}🔍 Verifying package integrity...${NC}"
    if unzip -t "$ZIP_FILE" >/dev/null 2>&1; then
        echo -e "${GREEN}✅ Package integrity verified!${NC}"
    else
        echo -e "${RED}❌ Package integrity check failed!${NC}"
        exit 1
    fi
fi

# Clean up build directory
echo -e "${BLUE}🧹 Cleaning up temporary files...${NC}"
rm -rf "$BUILD_DIR"

# Show directory contents
echo -e "${BLUE}📂 Package directory contents:${NC}"
ls -la "$DIST_DIR/"

echo ""
echo -e "${GREEN}🎉 Packaging complete!${NC}"
echo -e "${YELLOW}💡 Tip: You can now upload $ZIP_FILE_LATEST to WordPress!${NC}"