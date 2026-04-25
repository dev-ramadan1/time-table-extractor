# Smart Timetable Extractor

Smart Timetable Extractor is a modern, lightweight PHP web application that automatically extracts a student's personalized timetable by cross-referencing their Course Registration PDF with their institution's General Timetable PDF. 

It features a stunning, fully responsive glassmorphism UI with light and dark mode support, and allows students to effortlessly export their personalized timetables as beautifully styled PDFs or high-resolution PNG images.

## ✨ Features

- **Automated Extraction:** Intelligently parses University PDFs to extract your Programme, Level, and registered Course Codes.
- **Cross-Referencing Engine:** Matches your registered courses against the general timetable to build your personal schedule.
- **Clash Detection:** Automatically detects and highlights if two registered courses are scheduled at the exact same time.
- **Export to PDF:** Downloads a beautifully crafted, color-coded PDF using TCPDF.
- **Export to PNG:** Captures a high-resolution image of your timetable for quick sharing or saving to your camera roll.
- **Theme Support:** Fully responsive Light and Dark modes that respect system preferences and user toggles.
- **Extensionless URLs:** Clean, modern URLs powered by Apache `mod_rewrite` (`/result` instead of `/result.php`).
- **SEO Optimized:** Fully equipped with Open Graph, Twitter Cards, `robots.txt`, and XML sitemaps.

## 🛠️ Tech Stack

- **Backend:** PHP 8+ (Stateless architecture using Sessions)
- **Frontend:** HTML5, Vanilla JavaScript
- **Styling:** Tailwind CSS (via CDN)
- **PDF Parsing:** [Smalot PDF Parser](https://github.com/smalot/pdfparser)
- **PDF Generation:** [TCPDF](https://github.com/tecnickcom/TCPDF)
- **PNG Generation:** [html2canvas](https://html2canvas.hertzen.com/)

## 🚀 Installation & Setup

1. **Clone or Download** the repository to your local web server (e.g., XAMPP, LAMP, or Laragon).
   ```bash
   git clone https://github.com/yourusername/smart-timetable-extractor.git
   cd smart-timetable-extractor
   ```

2. **Install Dependencies** via Composer:
   ```bash
   composer install
   ```
   *(Ensure you have Composer installed. This will pull in `smalot/pdfparser` and `tecnickcom/tcpdf` into the `vendor/` directory).*

3. **Configure Apache (Optional but Recommended):**
   Ensure Apache's `mod_rewrite` is enabled to allow the `.htaccess` file to serve extensionless URLs.

4. **Directory Permissions:**
   Ensure the `uploads/` directory has write permissions so the application can temporarily store uploaded PDFs during extraction:
   ```bash
   chmod 777 uploads/
   ```

5. **Access the App:**
   Open your browser and navigate to the project directory (e.g., `http://localhost/extractor`).

## 📁 Project Structure

```text
/extractor
├── .htaccess               # Apache rules for clean URLs & redirects
├── composer.json           # PHP dependencies map
├── index.php               # Landing page and upload interface
├── process.php             # Core logic: handles uploads, parsing, and matching
├── result.php              # Dashboard displaying the parsed timetable
├── export_pdf.php          # Endpoint for generating the PDF download
├── icon.png                # Application logo, favicon, and OpenGraph image
├── robots.txt              # SEO crawling rules
├── sitemap.xml             # SEO sitemap
├── /assets
│   ├── /css
│   │   └── style.css       # Custom CSS overrides and animations
│   └── /js
│       ├── upload.js       # Drag-and-drop & form submission logic
│       └── result.js       # PNG capture & UI animation logic
├── /includes
│   ├── exporter.php        # TCPDF rendering engine logic
│   ├── parser.php          # PDF text extraction and regex matching logic
│   └── uploader.php        # Secure file upload validation
└── /uploads                # Temporary directory for uploaded PDFs
```

## 🔒 Security & Privacy
The application is entirely stateless. Uploaded PDFs are temporarily moved to the `uploads/` directory, parsed in memory, and **immediately securely deleted** via `unlink()` before the results page is even rendered. No personal user data or timetable data is stored permanently on the server or in a database.

## 📝 License
This project is open-source and available under the [MIT License](LICENSE).
