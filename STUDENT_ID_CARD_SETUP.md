# Student ID Card System Setup

## Overview
The Student ID Card system has been added to your existing CardVerify project with the exact design specification from your reference image.

## Files Created/Modified

### Database
- **`database/student_schema.sql`** - New schema with:
  - `students` table - stores student records
  - `student_card_types` table - stores card type configurations

### Backend
- **`app/helpers.php`** - Added student card functions:
  - `store_student_photo()` - handles student photo uploads
  - `generate_student_card_number()` - generates unique card numbers
  - `generate_student_verification_hash()` - creates secure verification tokens
  - `student_qr_code()` - generates QR codes

- **`public/index.php`** - Added routes:
  - `student-cards` - Admin dashboard to manage student cards
  - `student-add` - Add new student
  - `student-card/{id}` - Preview student card
  - `student-card-verify/{token}` - Public verification
  - `student-photo/{id}` - Student photo serving

### Frontend
- **`public/assets/student-id-card.css`** - New card design styles
- **`public/assets/app.css`** - Updated with student card styles

## Setup Instructions

1. **Run the student schema setup:**
   ```
   php setup-student.php
   ```
   Or access via: `http://localhost/Id/setup-student.php`

2. **Start your XAMPP servers:**
   - Apache
   - MySQL

3. **Access the Student Card system:**
   - Admin: `http://localhost/Id/student-cards`
   - Add student: `http://localhost/Id/student-add`

## Student Card Design

The card follows your exact specifications:

### Dimensions
- 3:2 aspect ratio (1536×1024px reference)
- Landscape orientation

### Colors
- Primary maroon: #A00048
- Dark navy: #10265B
- White: #FFFFFF
- Light pink: #E88CC4

### Layout
1. **Header** - Institution logo + name (25% height)
2. **Header Wave** - Maroon curved separator (SVG)
3. **Middle** - Student photo (25%) + details + QR code
4. **Bottom Waves** - Pink maroon decorative wave

## Features

- ✅ Student card generation
- ✅ Admin approval workflow
- ✅ Student photo upload
- ✅ QR code verification
- ✅ Print functionality
- ✅ Export to image

## Example Student Data

For testing, use:
- **Roll No:** 26549
- **Name:** Shelke Anjali Santosh
- **Course:** M.C.A.
- **Year:** 2026-2027

## Next Steps

1. Visit `http://localhost/Id/setup-student.php` to create the database tables
2. Log in as admin
3. Navigate to "Student Cards" in the admin panel
4. Add your first student
