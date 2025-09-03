# Amazon Deals Telegram Bot

A production-ready PHP Telegram bot that posts Amazon deals with affiliate links.

## Features

- ✅ Real-time deal posting via Apify webhooks
- ✅ Fallback polling mechanism
- ✅ Affiliate link generation with your tag
- ✅ Price change detection and updates
- ✅ Deduplication
- ✅ Rate limiting and retries
- ✅ Docker support
- ✅ Comprehensive tests

## Quick Start

### Using Docker (Recommended)

```bash
# Clone the repository
git clone https://github.com/yourusername/amazon-deals-bot.git
cd amazon-deals-bot

# Copy environment file
cp .env.example .env
# Edit .env with your credentials

# Start services
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate

# Start worker
docker-compose up -d worker