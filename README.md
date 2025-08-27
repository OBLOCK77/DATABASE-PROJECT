# Uploads Directory

This directory is used to store property images uploaded by agents and administrators.

## Directory Structure
```
uploads/
├── property1_main.jpg
├── property1_kitchen.jpg
├── property1_bedroom.jpg
├── property2_main.jpg
├── property2_living.jpg
├── property2_garden.jpg
└── ... (more property images)
```

## File Naming Convention
- Use descriptive names: `property_id_description.jpg`
- Example: `property1_main.jpg`, `property1_kitchen.jpg`

## Supported Formats
- JPEG (.jpg, .jpeg)
- PNG (.png)
- GIF (.gif)

## Image Guidelines
- **Main Image**: 800x600px minimum, used as property thumbnail
- **Gallery Images**: 1200x800px recommended for detailed viewing
- **File Size**: Keep under 5MB per image for optimal performance
- **Quality**: Use high-quality images for better user experience

## Security Notes
- Only image files are allowed
- File extensions are validated
- Uploaded files are scanned for malicious content
- Directory is not directly accessible via web

## Permissions
Ensure this directory has write permissions (755) for the web server user.
