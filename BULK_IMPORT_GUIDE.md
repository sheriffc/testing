# Bulk Product Import Feature

## Overview
The Bulk Product Import feature allows you to import multiple products into the inventory system at once using Excel or CSV files. This is useful for:
- Importing initial product catalogs
- Updating existing products in bulk
- Managing large inventory migrations
- Batch product additions

## Accessing the Feature

1. Navigate to **Products** page
2. Click the **"Bulk Import"** button in the top right
3. Or go directly to: `index.php?page=product_bulk_upload`

## Supported File Formats

### Excel Files
- **.xlsx** (Excel 2007+) - Recommended
- **.xls** (Excel 97-2003)

### CSV Files
- **.csv** - Comma-separated values (recommended for maximum compatibility)
- Supports both comma (,) and semicolon (;) as separators

## File Requirements

### File Size
- Maximum file size: **5MB**
- Recommended: Keep under 1000 rows for optimal performance

### Column Headers
The first row must contain column headers. Required columns are marked with *:

| Column Name | Type | Required | Example | Notes |
|---|---|---|---|---|
| sku | Text | * | AMOX-001 | Unique product code - duplicates trigger skip/update based on settings |
| name | Text | * | Amoxicillin 500mg | Product display name |
| category_name | Text | No | Antibiotics | Must match existing category name (case-insensitive) |
| description | Text | No | Brief description | Product description for reference |
| selling_price | Number | * | 2500 | Retail price in SLL (no currency symbol) |
| cost_price | Number | * | 1200 | Cost/purchase price in SLL |
| wholesale_price | Number | No | 1800 | Wholesale/bulk price in SLL |
| unit | Text | No | piece | Valid values: piece, kg, liter, meter, box, pack (default: piece) |
| min_stock_level | Number | No | 100 | Minimum stock for low stock alerts |
| max_stock_level | Number | No | 500 | Maximum warehouse capacity |
| reorder_point | Number | No | 150 | Inventory level that triggers reorder |
| status | Text | No | active | Valid values: active, inactive, discontinued (default: active) |
| barcode | Text | No | 1234567890 | Product barcode if applicable |
| weight | Number | No | 0.5 | Weight in kg for shipping calculations |

## Creating Your Import File

### Option 1: Using the Template

1. Click **"Download Template"** on the import page
2. Open the CSV template in Excel or your spreadsheet application
3. Fill in your product data following the format
4. Save and upload

### Option 2: Manual Creation

#### For Excel Files:
1. Create a new spreadsheet
2. Add column headers in the first row
3. Fill in product data starting from row 2
4. Save as `.xlsx`

#### For CSV Files:
1. Use any text editor or spreadsheet application
2. Follow standard CSV format:
```csv
sku,name,category_name,selling_price,cost_price,unit,status
PROD-001,Product One,Category A,1000,500,piece,active
PROD-002,Product Two,Category B,2000,1000,piece,active
```

## Import Process

### Step 1: Select File
- Click the upload area or drag and drop your file
- File must be less than 5MB

### Step 2: Configure Options

- **Skip Duplicates**: If enabled, products with duplicate SKUs are skipped (existing product unchanged)
- **Update Existing**: If enabled, products with matching SKU will be updated with new data

### Step 3: Review & Confirm
- Click **"Import Products"** to start the import
- A progress modal will show real-time import status
- Processing is automatic - modifications occur as data is validated

### Step 4: Review Results
- Upon completion, you'll see a results summary:
  - **Total Processed**: Total rows in file (excluding header)
  - **Successfully Imported**: Products created/updated successfully
  - **Skipped**: Duplicate SKUs (when skip duplicates is enabled)
  - **Failed**: Products that couldn't be imported due to errors
- Review any errors and their details
- All errors are listed with row number and specific issue

## Data Validation

### Automatic Validations
- **SKU** must not be empty
- **Product Name** must not be empty
- **Selling Price** must be a valid number
- **Cost Price** must be a valid number
- **Category** must match an existing category (if provided)
- **Unit** must be one of: piece, kg, liter, meter, box, pack
- **Status** must be one of: active, inactive, discontinued
- **Numeric Fields** (prices, quantities) are validated for numeric values

### Error Handling
If a product fails validation:
- The specific error is reported with the row number
- Product is skipped - existing product (if duplicate) is not modified
- Import continues with remaining products
- All errors are shown in detailed results table

## Example Import Scenarios

### Scenario 1: New Product Catalog
```
File: new_products.csv
Settings: Skip Duplicates = ON, Update Existing = OFF
Result: Only new products are added; any duplicates are skipped
```

### Scenario 2: Price Updates
```
File: price_update.csv (same SKUs with new prices)
Settings: Skip Duplicates = OFF, Update Existing = ON
Result: Existing products are updated with new prices
```

### Scenario 3: Initial Inventory Setup
```
File: initial_catalog.xlsx
Settings: Skip Duplicates = ON, Update Existing = OFF
Result: Complete catalog is imported; database starts with full product list
```

## Tips & Best Practices

1. **Always Download the Template First**
   - Ensures correct column names and format
   - Quick way to start your import file

2. **Validate Data Before Upload**
   - Ensure all required columns are present
   - Check for trailing/leading spaces in text fields
   - Verify numeric fields contain only numbers

3. **Category Names Must Match Exactly** (case-insensitive)
   - If category doesn't exist, the import fails for that product
   - Check your existing categories:
     - Antibiotics
     - Pain Relief
     - Cold & Flu
     - Vitamins
     - First Aid
     - Skincare
     - Digestive

4. **Use Meaningful SKUs**
   - SKUs should be unique and consistent
   - Examples: AMOX-001, VITC-100, BAND-STERILE
   - Avoid special characters that might cause encoding issues

5. **Price Values Should Not Include Currency**
   - Enter: 2500 (not SLL 2,500)
   - All prices are in SLL
   - Do not use commas as thousand separators

6. **Test with Small Batches First**
   - Import 10-20 products first
   - Check results and validate
   - Then proceed with full catalog

7. **Review Error Report Carefully**
   - Note which products failed and why
   - Fix the data and re-upload
   - Some products may successfully import while others fail

## Troubleshooting

### "File size exceeds 5MB limit"
- Split your import file into smaller batches
- Remove unnecessary columns

### "Unsupported file format"
- Ensure file extension is .csv, .xlsx, or .xls
- Save your file in correct format
- Check that Excel files are not corrupted

### "Category not found"
- Verify the category name matches exactly (but case-insensitive)
- Check available categories in system
- Create missing categories first, then import

### "Column not found" / Missing Required Fields
- Verify your file has a header row
- Check column names match exactly: sku, name, selling_price, cost_price
- Download template to verify correct column names

### Products Not Appearing After Import
- Check import results - verify products were marked as "Successfully Imported"
- Navigate to Products page and refresh
- Use filters to find newly imported products

## Import Limits & Performance

- **Maximum file size**: 5MB
- **Recommended maximum rows**: 1000 products per import
- **Processing time**: ~1-2 seconds per 100 products
- **Large imports**: May take several seconds, be patient

## Security Notes

- File uploads are only available to Admin and Manager roles
- All file uploads are temporary (deleted after import)
- Uploaded files are not stored permanently
- Import process validates all data before database insertion
- Failed imports do not create half-records

## Support

For issues with bulk import:
1. Review error messages in results
2. Check data format against requirements
3. Validate that all required fields are present
4. Try with the template file
5. Contact system administrator if problems persist
