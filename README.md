# 🔗 URL Shortener API

![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Status](https://img.shields.io/badge/Status-Complete-brightgreen?style=flat-square)
![Author](https://img.shields.io/badge/Author-Anesh%20Raj-teal?style=flat-square)

> Build your own bit.ly — submit a long URL, get a short code back, track every click. Clean PHP REST API with MySQL, custom code support, and click analytics.

## 🚀 Run Locally (XAMPP)

```bash
# 1. Copy folder to /xampp/htdocs/url-shortener/
# 2. Import schema.sql via phpMyAdmin
# 3. Open http://localhost/url-shortener/
```

## 📡 Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/` | API docs |
| POST | `/api/shorten` | Create short URL |
| GET | `/api/urls` | List all URLs |
| GET | `/api/url/{code}` | URL details + click history |
| GET | `/go/{code}` | Redirect to original URL |
| DELETE | `/api/url/{code}` | Delete a URL |
| GET | `/api/stats` | Overall statistics |

## 💡 Example

```bash
# Create short URL
POST /api/shorten
{ "url": "https://www.linkedin.com/in/anesh-raj", "custom_code": "anesh" }

# Response
{ "short_url": "http://localhost/go/anesh", "clicks": 0 }

# Redirect
GET /go/anesh  →  302 redirect to LinkedIn
```

## 🧠 What this demonstrates
- Clean PHP REST API without a framework
- MySQL PDO with prepared statements (SQL injection safe)
- URL validation, duplicate detection, custom codes
- Click tracking with IP and user agent logging
- Collision-safe random code generation
- `.htaccess` routing for clean URLs

## 👤 Author
**Anesh Raj** · [Portfolio](https://anesh-a11.github.io) · [LinkedIn](https://linkedin.com/in/anesh-raj)
