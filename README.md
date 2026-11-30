# Smart AI Final Year Project Management System (FYPMS)

A web-based Final Year Project Management System developed for **UOW Malaysia** using **Laravel**, **MySQL**, **Laragon**, **Ollama AI**, and **n8n** workflow automation.

## Key Features
- Final Year Project lifecycle, milestones, and management workflows
- AI-assisted features powered by **Ollama**
- Automated notifications and workflow triggers via **n8n** webhooks
- UML and system design documentation stored in `docs/`

## Tech Stack
- **Backend:** PHP, Laravel
- **Database:** MySQL (via phpMyAdmin)
- **Local Server:** Laragon
- **AI & Automation:** Ollama, n8n

## Local Setup (Laragon)
1. Place or clone the project inside Laragon's `www` directory (`fypms`).
2. Copy `.env.example` to `.env` and configure your database settings.
3. Install dependencies and run migrations:
   ```bash
   composer install
   npm install && npm run build
   php artisan key:generate
   php artisan migrate
