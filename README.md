<div align="center">

# 🔗 Bio Link Manager

### A Modern Linktree Alternative Built with Pure PHP

[![PHP Version](https://img.shields.io/badge/PHP-7.4%2B-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
[![PRs Welcome](https://img.shields.io/badge/PRs-welcome-brightgreen.svg)](https://github.com/xnuvers007/linktreeinfinityfree/pulls)

**[Features](#-features)** • **[Demo](#-demo)** • **[Installation](#-installation)** • **[Documentation](#-documentation)** • **[Contributing](#-contributing)**

<img src="https://img.shields.io/badge/Status-Production%20Ready-success" alt="Status">

</div>

---

## 📖 About

**Bio Link Manager** is a feature-rich, self-hosted alternative to Linktree that gives you complete control over your bio links. Built with pure PHP (no frameworks), it's lightweight, fast, and perfect for shared hosting environments like InfinityFree.

### 🎯 Why Choose This?

- ✅ **100% Free & Open Source** - No subscriptions or hidden fees
- ✅ **Self-Hosted** - You own your data
- ✅ **No Framework Overhead** - Pure PHP for maximum compatibility
- ✅ **Highly Customizable** - Complete control over appearance
- ✅ **Production Ready** - Secure, tested, and optimized

---

## ✨ Features

### 🎨 **Customization**
- 🌈 Multiple background options (Solid color, Gradient, Image)
- 🎨 Custom theme colors and fonts
- 💅 Custom CSS support
- ✨ Smooth animations and transitions

### 🔒 **Advanced Link Management**
- 📌 Unlimited bio links
- 🔐 PIN-protected private links
- ⏰ Time-based link expiration
- 📊 Click tracking and analytics
- 🎯 Custom link icons (Font Awesome)

### 👥 **User Management**
- 🔑 Secure authentication system
- 👤 Public profile pages
- 📊 Personal dashboard
- ⚙️ Account settings
- 👑 Admin/Owner role with special permissions

### 📊 **Analytics & Tracking**
- 📈 Total and daily page views
- 🖱️ Click tracking per link
- 🌐 IP and User Agent logging
- 📅 Visitor statistics
- 📊 Real-time analytics

### 🎮 **Interactive Widgets**
- 📣 Announcement banners (Admin only)
- 💬 Random daily quotes
- 🎵 Spotify "Now Playing" widget
- ⏰ Online/Last active status
- 🎲 Mini games (Guess Number, Spin Wheel, Emoji Tap)

### 🛡️ **Security**
- 🔒 PDO Prepared Statements (SQL Injection protection)
- 🔐 Password hashing (bcrypt)
- 🛡️ CSRF protection
- 🚫 XSS protection
- 📝 Input validation and sanitization
- 🔐 Session security

### 🚀 **PWA Support**
- 📱 Progressive Web App ready
- 🌐 Offline support
- 📲 Installable on mobile devices
- ⚡ Fast loading with service worker

---

## 🛠️ Tech Stack

### Backend
- **PHP 7.4+** - Pure PHP, no frameworks
- **MySQL/MariaDB** - Database with PDO
- **Apache** - Web server with .htaccess

### Frontend
- **HTML5 & CSS3** - Semantic markup
- **Tailwind CSS** - Utility-first CSS framework
- **JavaScript ES6+** - Modern vanilla JS
- **SweetAlert2** - Beautiful alerts
- **Font Awesome** - Icon library

---

## 📁 Project Structure

```
📦 linktree-infinityfree/
├── 📂 config/              # Configuration files
│   ├── config.php          # Main configuration
│   └── database.php        # Database connection
├── 📂 auth/                # Authentication
│   ├── Auth.php            # Auth class
│   ├── login.php           # Login page
│   └── register.php        # Registration page
├── 📂 dashboard/           # User dashboard
│   ├── index.php           # Dashboard home
│   ├── links.php           # Link management
│   ├── appearance.php      # Appearance settings
│   ├── settings.php        # Account settings
│   └── announcements.php   # Admin announcements
├── 📂 public/              # Public pages
│   ├── profile.php         # Public profile
│   └── redirect.php        # Link redirect & tracking
├── 📂 api/                 # API endpoints
│   └── index.php           # API router
├── 📂 views/               # Error pages
│   ├── 403.php             # Forbidden
│   ├── 404.php             # Not found
│   ├── 500.php             # Server error
│   └── 503.php             # Service unavailable
├── 📂 includes/            # Utilities
│   ├── pwa-head.php        # PWA meta tags
│   └── convert-ico.py      # Icon converter
├── 📄 index.php            # Main entry point
├── 📄 database.sql         # Database schema
├── 📄 .htaccess            # Apache configuration
├── 📄 manifest.json        # PWA manifest
├── 📄 sw.js                # Service worker
└── 📄 README.md            # This file
```

---

## 🚀 Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7+ or MariaDB 10.2+
- Apache web server with mod_rewrite enabled
- Basic knowledge of PHP and MySQL

### Quick Start (InfinityFree Hosting)

1. **Download or Clone Repository**
   ```bash
   git clone https://github.com/xnuvers007/linktreeinfinityfree.git
   cd linktreeinfinityfree
   ```

2. **Upload to Hosting**
   - Login to your InfinityFree control panel
   - Open File Manager
   - Navigate to `htdocs` folder
   - Upload all files

3. **Create Database**
   - Go to MySQL Databases in control panel
   - Create new database
   - Note down: Database name, Username, Password, Host

4. **Import Database**
   - Open phpMyAdmin
   - Select your database
   - Import `database.sql` file

5. **Configure Application**
   
   Edit `config/config.php`:
   ```php
   define('DB_HOST', 'your-host');
   define('DB_NAME', 'your-database-name');
   define('DB_USER', 'your-username');
   define('DB_PASS', 'your-password');
   
   define('SITE_URL', 'https://yourdomain.com');
   define('OWNER_USERNAME', 'admin'); // Change this
   ```

6. **Create Admin Account**
   - Visit: `https://yourdomain.com/auth/register.php`
   - Register with the username you set as `OWNER_USERNAME`
   - This account will have admin privileges

### Local Development Setup

1. **Install XAMPP/WAMP/MAMP**
   - Download and install local server environment

2. **Clone Repository**
   ```bash
   git clone https://github.com/xnuvers007/linktreeinfinityfree.git
   cd linktreeinfinityfree
   ```

3. **Create Database**
   ```sql
   CREATE DATABASE biolink;
   ```

4. **Import Schema**
   - Open phpMyAdmin
   - Import `database.sql`

5. **Update Configuration**
   
   Edit `config/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'biolink');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   
   define('SITE_URL', 'http://localhost/linktreeinfinityfree');
   ```

6. **Start Development Server**
   - Start Apache and MySQL
   - Visit: `http://localhost/linktreeinfinityfree`

> 📚 **Detailed Installation Guide**: See [INSTALL_GUIDE.md](INSTALL_GUIDE.md) for step-by-step instructions.

---

## 📚 Documentation

### Configuration

#### Main Configuration (`config/config.php`)

```php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');

// Site Configuration
define('SITE_URL', 'https://yourdomain.com');
define('SITE_NAME', 'Bio Link');
define('OWNER_USERNAME', 'admin');

// Security
define('SESSION_LIFETIME', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);
```

#### .htaccess Configuration

The `.htaccess` file includes:
- Clean URL routing
- Security headers
- HTTPS redirect (optional)
- File upload protection

### Usage

#### Creating Links

1. Login to your dashboard
2. Navigate to "Links" page
3. Click "Add New Link"
4. Fill in details:
   - Title
   - URL
   - Icon (Font Awesome class)
   - PIN (optional, for private links)
   - Expiration date (optional)

#### Customizing Appearance

1. Go to "Appearance" page
2. Choose background type:
   - Solid color
   - Gradient (two colors)
   - Image upload
3. Select theme color
4. Choose font family
5. Add custom CSS (optional)

#### Admin Features

If logged in as owner:
- Access "Announcements" page
- Create site-wide announcements
- View all users' statistics

### API Endpoints

For detailed API documentation, see [API_DOCUMENTATION.md](API_DOCUMENTATION.md)

**Available Endpoints:**

- `GET /public/profile.php?u={username}` - View public profile
- `GET /public/redirect.php?id={link_id}` - Redirect and track clicks
- `POST /api/index.php` - Various API operations

---

## 🔒 Security

This application implements multiple security layers:

### Database Security
- ✅ PDO with prepared statements
- ✅ Parameter binding
- ✅ Input sanitization

### Authentication
- ✅ Bcrypt password hashing
- ✅ Session-based authentication
- ✅ Login attempt limiting
- ✅ Session timeout

### Input Validation
- ✅ Server-side validation
- ✅ XSS protection
- ✅ CSRF tokens
- ✅ File upload validation

### Server Security
- ✅ .htaccess restrictions
- ✅ Directory browsing disabled
- ✅ Security headers
- ✅ Error handling

---

## 🎨 Screenshots

### Dashboard
![Dashboard](https://via.placeholder.com/800x400?text=Dashboard+Screenshot)

### Public Profile
![Public Profile](https://via.placeholder.com/800x400?text=Public+Profile+Screenshot)

### Link Management
![Link Management](https://via.placeholder.com/800x400?text=Link+Management+Screenshot)

### Appearance Customization
![Appearance](https://via.placeholder.com/800x400?text=Appearance+Customization+Screenshot)

---

## 🤝 Contributing

Contributions are welcome! Here's how you can help:

1. **Fork the Repository**
   ```bash
   git fork https://github.com/xnuvers007/linktreeinfinityfree.git
   ```

2. **Create Feature Branch**
   ```bash
   git checkout -b feature/AmazingFeature
   ```

3. **Commit Changes**
   ```bash
   git commit -m 'Add some AmazingFeature'
   ```

4. **Push to Branch**
   ```bash
   git push origin feature/AmazingFeature
   ```

5. **Open Pull Request**

### Contribution Guidelines

- Follow PSR-12 coding standards for PHP
- Write clear commit messages
- Add comments for complex logic
- Test your changes thoroughly
- Update documentation if needed

---

## 🐛 Bug Reports & Feature Requests

Found a bug or have a feature request?

- 🐛 **Bug Reports**: [Open an issue](https://github.com/xnuvers007/linktreeinfinityfree/issues/new?template=bug_report.md)
- 💡 **Feature Requests**: [Request a feature](https://github.com/xnuvers007/linktreeinfinityfree/issues/new?template=feature_request.md)

---

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

```
MIT License

Copyright (c) 2026 xnuvers007

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

---

## 🙏 Acknowledgments

- [Tailwind CSS](https://tailwindcss.com/) - For beautiful UI components
- [Font Awesome](https://fontawesome.com/) - For amazing icons
- [SweetAlert2](https://sweetalert2.github.io/) - For elegant alerts
- [InfinityFree](https://infinityfree.com/) - For free hosting platform

---

## 📞 Support

Need help? Here's how to get support:

- 📖 **Documentation**: Check [INSTALL_GUIDE.md](INSTALL_GUIDE.md) and [API_DOCUMENTATION.md](API_DOCUMENTATION.md)
- 💬 **Discussions**: [GitHub Discussions](https://github.com/xnuvers007/linktreeinfinityfree/discussions)
- 🐛 **Issues**: [GitHub Issues](https://github.com/xnuvers007/linktreeinfinityfree/issues)
- 📧 **Email**: support@yourdomain.com

---

## 🗺️ Roadmap

### Version 2.0 (Planned)
- [ ] Multi-language support
- [ ] Dark mode toggle
- [ ] Advanced analytics dashboard
- [ ] QR code generation
- [ ] Social media integration
- [ ] Email notifications
- [ ] API rate limiting
- [ ] Two-factor authentication

### Version 2.1 (Future)
- [ ] Link scheduling
- [ ] A/B testing for links
- [ ] Custom domains per user
- [ ] Team collaboration features
- [ ] Export analytics data
- [ ] Mobile app

---

## ⭐ Star History

[![Star History Chart](https://api.star-history.com/svg?repos=xnuvers007/linktreeinfinityfree&type=Date)](https://star-history.com/#xnuvers007/linktreeinfinityfree&Date)

---

<div align="center">

### Made with ❤️ by [xnuvers007](https://github.com/xnuvers007)

**If you find this project helpful, please consider giving it a ⭐️**

[⬆ Back to Top](#-bio-link-manager)

</div>
