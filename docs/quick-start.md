# WP Monaco Editor - Quick Start Guide

## Installation

1. **Copy plugin to WordPress:**
   ```bash
   # Navigate to your WordPress plugins directory
   cd /path/to/wordpress/wp-content/plugins/
   
   # Copy the plugin folder
   cp -r /path/to/wp-monaco-editor ./
   ```

2. **Activate the plugin:**
   - Log in to WordPress Admin
   - Go to **Plugins** > **Installed Plugins**
   - Find "WP Monaco Editor"
   - Click **Activate**

3. **Access the editor:**
   - Look for **Code Editor** in the admin sidebar
   - Click to open the editor interface

## Default Configuration

The plugin activates with these safe defaults:

- **Allowed Folders:** `wp-content/themes`, `wp-content/plugins`
- **Required Capability:** `manage_options` (Administrators only)
- **Allowed Operations:**
  - ✅ Read Files
  - ✅ Write/Edit Files
  - ✅ Rename Files/Folders
  - ✅ Create Folders
  - ❌ Delete Files/Folders (disabled for safety)
- **Editor Theme:** Dark (vs-dark)
- **Font Size:** 14px
- **Auto-Save:** Enabled (1 second delay)

## First Steps

### 1. Open a File

1. Expand a folder in the left sidebar (click the arrow)
2. Click on any file to open it
3. The file opens in a new tab

### 2. Edit and Save

1. Make your changes in the editor
2. Press **Ctrl+S** (or **Cmd+S** on Mac) to save
3. Or wait 1 second for auto-save

### 3. Configure Settings

1. Go to **Code Editor** > **Settings**
2. Add/remove allowed folders
3. Adjust editor preferences
4. Click **Save Changes**

## Common Tasks

### Add a New Folder to Whitelist

1. Go to **Code Editor** > **Settings**
2. Under "Allowed Folders", click **Add Folder**
3. Enter folder path (e.g., `wp-content/uploads`)
4. Click **Save Changes**

### Enable Delete Operation

1. Go to **Code Editor** > **Settings**
2. Under "Allowed Operations", check **Delete Files/Folders**
3. Click **Save Changes**

### Change Editor Theme

1. Go to **Code Editor** > **Settings**
2. Under "Editor Theme", select **Light**, **Dark**, or **High Contrast**
3. Click **Save Changes**
4. Refresh the Code Editor page

## Keyboard Shortcuts

| Action | Windows/Linux | Mac |
|--------|--------------|-----|
| Save | Ctrl+S | Cmd+S |
| Find | Ctrl+F | Cmd+F |
| Replace | Ctrl+H | Cmd+H |
| Undo | Ctrl+Z | Cmd+Z |
| Redo | Ctrl+Shift+Z | Cmd+Shift+Z |
| Go to Line | Ctrl+G | Cmd+G |
| Comment Line | Ctrl+/ | Cmd+/ |

## Safety Tips

⚠️ **Before editing files:**

1. **Backup your site** - Always have a recent backup
2. **Test on staging** - Try changes on a test site first
3. **Start small** - Make one change at a time
4. **Know what you're editing** - Understand the code

⚠️ **While editing:**

1. **Save frequently** - Don't rely only on auto-save
2. **Test changes** - Preview your site after edits
3. **Use version control** - Consider using Git
4. **Document changes** - Keep notes of what you changed

## Troubleshooting

### Files not showing?
- Check **Settings** > **Allowed Folders**
- Ensure folders exist and are readable

### Cannot save file?
- Check file permissions on server
- Verify **Write/Edit Files** is enabled in settings

### Editor not loading?
- Check browser console for errors
- Try a different browser
- Clear browser cache

## Getting Help

- **README:** See [README.md](../README.md) for full documentation
- **User Guide:** See [docs/user-guide.md](user-guide.md) for detailed instructions
- **Walkthrough:** See walkthrough artifact for implementation details

## Plugin Structure

```
wp-monaco-editor/
├── wp-monaco-editor.php       # Main plugin file
├── includes/                  # PHP classes
│   ├── class-admin-menu.php
│   ├── class-admin-page.php
│   ├── class-filesystem-api.php
│   └── class-settings.php
├── assets/                    # Frontend assets
│   ├── js/
│   │   ├── api-client.js
│   │   ├── file-explorer.js
│   │   └── monaco-editor.js
│   └── css/
│       └── admin-page.css
└── docs/                      # Documentation
    └── user-guide.md
```

## Support

For issues or questions:
1. Check the documentation
2. Review settings configuration
3. Check browser console for errors
4. Contact your site administrator

---

**Version:** 1.0.0  
**Requires:** WordPress 5.8+, PHP 7.4+  
**License:** GPL v2 or later
