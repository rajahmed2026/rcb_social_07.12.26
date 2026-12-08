# 🏏 REAL CHALLENGER BOYS (RCB) — Cricket Team Website

এই প্রজেক্টটি **Node.js + Express + TypeScript + EJS** ভিত্তিক সংস্করণ (মূল Laravel অ্যাপ থেকে AI Studio-তে পোর্ট ও আপডেট করা), যা কোনো আলাদা PHP/Composer বা MySQL সেটআপ ছাড়াই সরাসরি চলে।

> **গুরুত্বপূর্ণ নোট:** এই ফোল্ডারে PHP/Laravel (`composer.json` বা `artisan`) নেই—তাই `composer install` বা `php artisan serve` এখানে চলবে না। পরিবর্তে নিচের **Node.js** কমান্ড ব্যবহার করুন।

## লোকাল সেটআপ ও চালু করার নিয়ম

1. আপনার কম্পিউটারে **Node.js (v20+ বা v22)** ইনস্টল থাকতে হবে।
2. প্রজেক্ট ফোল্ডারে টার্মিনাল খুলে ডিপেন্ডেন্সি ইনস্টল করুন:
   ```bash
   npm install
   ```
3. সাথে সাথে পুরো সাইট ও অ্যাডমিন প্যানেল লাইভ চালু করুন:
   ```bash
   npm run dev
   ```
   অথবা প্রোডাকশনের জন্য:
   ```bash
   npm start
   ```
4. ব্রাউজারে খুলুন:
   - ওয়েবসাইট: `http://localhost:3000`
   - অ্যাডমিন প্যানেল: `http://localhost:3000/admin`
   - সাইট সেটিংস ও SQL/JSON ব্যাকআপ: `http://localhost:3000/admin/settings`

## প্রজেক্ট স্ট্রাকচার

- `server.ts` — মূল Express সার্ভার, OpenGraph `/og-image/*.jpg` জেনারেটর এবং ভিউ হেল্পার
- `src/store.ts` — `data/seed.json` ভিত্তিক ডেটা স্টোর ও স্কোরকার্ড/টুর্নামেন্ট লজিক
- `src/routes/public.ts` — ফ্রন্টএন্ড সব পেজ, সার্চ, প্লেয়ার প্রোফাইল ও লাইভ স্কোর
- `src/routes/admin.ts` — অ্যাডমিন ড্যাশবোর্ড, টুর্নামেন্ট, ম্যাচ, স্কোয়াড, স্কোরবোর্ড, ইউজার ও সাইট সেটিংস
- `src/sqlExport.ts` — আপডেটকৃত ডেটা থেকে `rcb_database_updated.sql` তৈরি ও ডাউনলোড
- `views/` — ফ্রন্টএন্ড ও অ্যাডমিন EJS টেমপ্লেটসমূহ
- `data/seed.json` — সম্পূর্ণ প্রিলোডেড ডাটাবেজ (MySQL ছাড়াই অটো কাজ করে)
- `data/rcb_database_updated.sql` — সর্বশেষ SQL ব্যাকআপ ফাইল
