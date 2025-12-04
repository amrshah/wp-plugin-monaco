# WP Monaco Editor - User Guide

## Getting Started

### Accessing the Editor

1. Log in to your WordPress admin panel
2. Look for **Code Editor** in the left sidebar menu
3. Click on it to open the editor interface

### Understanding the Interface

The editor interface consists of three main areas:

#### 1. File Explorer (Left Sidebar)
- Shows a tree view of allowed folders
- Click folder names to expand/collapse
- Click file names to open them in the editor

#### 2. Editor Area (Center)
- Displays the code editor
- Shows tabs for open files at the top
- Provides syntax highlighting and code completion

#### 3. Status Bar (Bottom)
- Shows current file name and language
- Displays cursor position (line and column)

## Working with Files

### Opening Files

1. **Browse Folders**: Click the arrow icon next to a folder name to expand it
2. **Select File**: Click on any file name to open it
3. **Multiple Files**: You can open multiple files - each opens in a new tab

### Editing Files

1. **Click in Editor**: Click anywhere in the code to start editing
2. **Type Changes**: Make your changes directly in the editor
3. **Syntax Highlighting**: Code is automatically highlighted based on file type
4. **Auto-Complete**: Press `Ctrl+Space` for code suggestions

### Saving Files

**Manual Save:**
- Press `Ctrl+S` (Windows/Linux) or `Cmd+S` (Mac)
- Or wait for auto-save (if enabled)

**Auto-Save:**
- Enabled by default with 1-second delay
- Modified files show a dot (•) next to the file name
- Files are automatically saved after you stop typing

### Managing Tabs

**Switch Between Tabs:**
- Click on any tab to switch to that file

**Close Tabs:**
- Click the × icon on the tab
- You'll be warned if the file has unsaved changes

**Modified Indicator:**
- Tabs with unsaved changes show a blue dot (•)

## Editor Features

### Syntax Highlighting

The editor automatically detects file types and applies appropriate syntax highlighting:

- **PHP**: `.php` files
- **JavaScript**: `.js`, `.jsx` files
- **CSS**: `.css`, `.scss`, `.sass`, `.less` files
- **HTML**: `.html`, `.htm` files
- **JSON**: `.json` files
- **Markdown**: `.md` files
- And many more...

### Code Completion (IntelliSense)

1. Start typing a function or variable name
2. Press `Ctrl+Space` to see suggestions
3. Use arrow keys to navigate suggestions
4. Press `Enter` to accept a suggestion

### Find and Replace

**Find:**
- Press `Ctrl+F` (Cmd+F on Mac)
- Type your search term
- Use arrows to navigate results

**Replace:**
- Press `Ctrl+H` (Cmd+H on Mac)
- Enter find and replace terms
- Click replace buttons as needed

### Multiple Cursors

1. Hold `Alt` and click to add cursors
2. Or press `Ctrl+Alt+Down/Up` to add cursors above/below
3. Type to edit all locations simultaneously

### Code Folding

- Click the arrow icons in the gutter to fold/unfold code blocks
- Useful for collapsing functions or large blocks

## Keyboard Shortcuts

### File Operations
- `Ctrl+S` / `Cmd+S` - Save file

### Editing
- `Ctrl+Z` / `Cmd+Z` - Undo
- `Ctrl+Shift+Z` / `Cmd+Shift+Z` - Redo
- `Ctrl+X` / `Cmd+X` - Cut
- `Ctrl+C` / `Cmd+C` - Copy
- `Ctrl+V` / `Cmd+V` - Paste
- `Ctrl+A` / `Cmd+A` - Select all

### Search
- `Ctrl+F` / `Cmd+F` - Find
- `Ctrl+H` / `Cmd+H` - Replace
- `F3` - Find next
- `Shift+F3` - Find previous

### Navigation
- `Ctrl+G` / `Cmd+G` - Go to line
- `Ctrl+Home` - Go to beginning of file
- `Ctrl+End` - Go to end of file

### Code
- `Ctrl+/` / `Cmd+/` - Toggle line comment
- `Ctrl+]` / `Cmd+]` - Indent line
- `Ctrl+[` / `Cmd+[` - Outdent line
- `Alt+Up/Down` - Move line up/down

## Configuring the Editor

### Accessing Settings

1. Go to **Code Editor > Settings**
2. Configure your preferences
3. Click **Save Changes**

### Folder Access Control

**Adding Folders:**
1. Click **Add Folder** button
2. Enter folder path (e.g., `wp-content/themes/my-theme`)
3. Click **Save Changes**

**Removing Folders:**
1. Click the × button next to the folder
2. Click **Save Changes**

**Important Notes:**
- Paths are relative to WordPress root
- Access is restricted to WordPress directory only
- Use forward slashes (/) in paths

### Security Settings

**Required Capability:**
- Choose who can access the editor
- Options: Administrator, Edit Themes, Edit Plugins
- Default: Administrator only

**Allowed Operations:**
- ✓ Read Files - View file contents
- ✓ Write/Edit Files - Modify files
- ✓ Delete Files/Folders - Remove files
- ✓ Rename Files/Folders - Rename items
- ✓ Create Folders - Make new directories

**Recommendation:** Disable delete operations if not needed for extra safety.

### Editor Preferences

**Theme:**
- Light - Bright background
- Dark - Dark background (default)
- High Contrast - Maximum contrast

**Font Size:**
- Range: 10-24 pixels
- Default: 14 pixels
- Adjust for comfort

**Auto-Save:**
- Enable/disable automatic saving
- Set delay in milliseconds (500-5000ms)
- Default: 1000ms (1 second)

## Best Practices

### Before Editing

1. **Backup Your Site** - Always have a recent backup
2. **Use Staging** - Test changes on staging first
3. **Know What You're Editing** - Understand the code you're changing

### While Editing

1. **Save Frequently** - Don't rely only on auto-save
2. **Test Changes** - Preview your site after changes
3. **One File at a Time** - Focus on one change at a time
4. **Comment Your Code** - Add comments explaining changes

### After Editing

1. **Test Thoroughly** - Check all affected functionality
2. **Monitor Errors** - Watch for PHP or JavaScript errors
3. **Document Changes** - Keep notes of what you changed
4. **Clear Caches** - Clear WordPress and browser caches

## Troubleshooting

### Common Issues

**Problem: Files not showing in explorer**
- Solution: Check folder whitelist in settings
- Ensure folders exist and are readable

**Problem: Cannot save file**
- Solution: Check write permissions on server
- Verify write operations are enabled in settings

**Problem: Editor not loading**
- Solution: Check browser console for errors
- Try different browser
- Clear browser cache

**Problem: Changes not appearing on site**
- Solution: Clear WordPress cache
- Clear browser cache
- Check if correct file was edited

### Getting Help

If you encounter issues:

1. Check the README file
2. Review settings configuration
3. Check browser console for errors
4. Contact your site administrator
5. Open an issue on GitHub

## Tips and Tricks

### Productivity Tips

1. **Use Keyboard Shortcuts** - Faster than mouse clicks
2. **Multiple Tabs** - Compare files side by side
3. **Find in Files** - Search across multiple files
4. **Code Folding** - Collapse code you're not working on
5. **Auto-Complete** - Let the editor help you type

### Safety Tips

1. **Always Backup** - Before making changes
2. **Test First** - On staging or local environment
3. **Small Changes** - Make incremental changes
4. **Save Often** - Don't lose your work
5. **Know Undo** - Ctrl+Z is your friend

### Performance Tips

1. **Close Unused Tabs** - Keep only needed files open
2. **Limit Folder Access** - Only whitelist needed folders
3. **Regular Cleanup** - Remove old backup files
4. **Monitor Size** - Large files may be slow

## Advanced Features

### Working with PHP

- Syntax highlighting for PHP code
- Auto-completion for PHP functions
- Bracket matching for PHP blocks

### Working with JavaScript

- ES6+ syntax support
- JSX support for React
- Auto-completion for JavaScript APIs

### Working with CSS

- CSS3 property support
- SCSS/SASS syntax support
- Color picker for color values
- Auto-completion for properties

### Working with HTML

- HTML5 tag support
- Auto-closing tags
- Emmet abbreviations support
- Attribute suggestions

## Conclusion

The WP Monaco Editor provides a powerful, modern code editing experience right in your WordPress admin. Take time to learn the features and shortcuts to maximize your productivity.

Remember: With great power comes great responsibility. Always backup, test, and be careful when editing files that power your WordPress site.

Happy coding! 🚀
