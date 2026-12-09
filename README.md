# 🏏 REAL CHALLENGER BOYS (RCB) — Cricket Team Website

এই প্রজেক্টটি **Node.js + Express + TypeScript + EJS** ভিত্তিক সংস্করণ, যা কোনো MySQL সার্ভার ছাড়াই প্রিলোডেড `data/seed.json` দিয়ে সরাসরি চলে।

> **Windows-এ `'npm' is not recognized` দেখালে কী করবেন?**  
> আপনার কম্পিউটারে **Node.js** ইনস্টল করা নেই। নিচের ধাপ ১ অনুযায়ী একবার Node.js ইনস্টল করে নিন, এরপর `start.bat`, `php artisan serve` বা `npm run dev`—সবগুলোই সরাসরি কাজ করবে।

## লোকাল সেটআপ ও চালু করার নিয়ম

1. **Node.js (LTS) ইনস্টল করুন (একবারই করতে হবে):**
   - ডাউনলোড লিংক: [https://nodejs.org/](https://nodejs.org/) (LTS ভার্সন ইনস্টল করুন)
   - অথবা Windows Terminal / PowerShell-এ চালান:
     ```powershell
     winget install OpenJS.NodeJS.LTS
     ```
   - ইনস্টল শেষে **পুরোনো Command Prompt (CMD) বন্ধ করে নতুন করে খুলুন**।

2. **যেকোনো একটি উপায়ে ওয়েবসাইট লাইভ করুন:**
   - **উপায় ১ (সবচেয়ে সহজ — Windows):** প্রজেক্ট ফোল্ডারের `start.bat` ফাইলে ডাবল ক্লিক করুন।
   - **উপায় ২ (PHP CLI থাকলে):**
     ```bash
     php artisan serve
     ```
     *(এটি অটোমেটিক `node_modules` না থাকলে `npm install` করে সাইট লাইভ করে দেবে।)*
   - **উপায় ৩ (Node.js কমান্ড):**
     ```bash
     npm install
     npm run dev
     ```

3. **ব্রাউজারে খুলুন:**
   - ওয়েবসাইট: `http://localhost:3000`
   - অ্যাডমিন প্যানেল: `http://localhost:3000/admin`
   - সাইট সেটিংস ও SQL/JSON ব্যাকআপ: `http://localhost:3000/admin/settings`

## প্রজেক্ট স্ট্রাকচার

- `server.ts` — মূল Express সার্ভার, OpenGraph `/og-image/*.jpg` জেনারেটর এবং ভিউ হেল্পার
- `artisan` / `start.bat` — লোকাল সার্ভার ও ডিপেন্ডেন্সি অটো-লঞ্চার
- `src/store.ts` — `data/seed.json` ভিত্তিক ডেটা স্টোর ও স্কোরকার্ড/টুর্নামেন্ট লজিক
- `src/routes/public.ts` — ফ্রন্টএন্ড সব পেজ, সার্চ, প্লেয়ার প্রোফাইল ও লাইভ স্কোর
- `src/routes/admin.ts` — অ্যাডমিন ড্যাশবোর্ড, টুর্নামেন্ট, ম্যাচ, স্কোয়াড, স্কোরবোর্ড, ইউজার ও সাইট সেটিংস
- `src/sqlExport.ts` — আপডেটকৃত ডেটা থেকে `rcb_database_updated.sql` তৈরি ও ডাউনলোড
- `views/` — ফ্রন্টএন্ড ও অ্যাডমিন EJS টেমপ্লেটসমূহ
- `data/seed.json` — সম্পূর্ণ প্রিলোডেড ডাটাবেজ
- `data/rcb_database_updated.sql` — সর্বশেষ SQL ব্যাকআপ ফাইল
