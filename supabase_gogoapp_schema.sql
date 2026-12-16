-- ==============================================================================
-- Gold Gold Help BeCare - Back Office Admin Dashboard
-- Supabase PostgreSQL Schema & Seed Data
-- Run in Supabase SQL Editor to enable full live database & Realtime support
-- ==============================================================================

-- Enable UUID generation
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- 1. Profiles / Users
CREATE TABLE IF NOT EXISTS public.gogo_profiles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_code TEXT UNIQUE NOT NULL,
    full_name TEXT NOT NULL,
    email TEXT UNIQUE,
    phone TEXT,
    role TEXT NOT NULL DEFAULT 'member' CHECK (role IN ('member', 'vendor', 'admin', 'super_admin')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended')),
    avatar_initials TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2. Business Categories
CREATE TABLE IF NOT EXISTS public.gogo_categories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    slug TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    icon TEXT NOT NULL DEFAULT '🏷️',
    color_class TEXT NOT NULL DEFAULT 'bg-emerald-100 text-emerald-600',
    store_count INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 3. Stores & Partners
CREATE TABLE IF NOT EXISTS public.gogo_stores (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name TEXT NOT NULL,
    description TEXT,
    category_name TEXT NOT NULL,
    category_icon TEXT NOT NULL DEFAULT '🏪',
    owner_name TEXT NOT NULL,
    phone TEXT,
    lat DOUBLE PRECISION NOT NULL DEFAULT 13.7563,
    lng DOUBLE PRECISION NOT NULL DEFAULT 100.5018,
    verified_status TEXT NOT NULL DEFAULT 'pending' CHECK (verified_status IN ('pending', 'verified', 'rejected')),
    live_status TEXT NOT NULL DEFAULT 'offline' CHECK (live_status IN ('online', 'offline')),
    rating NUMERIC(2,1) NOT NULL DEFAULT 5.0,
    promo_text TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 4. Live Heartbeat GPS Locations (Members & Mobile Vendors)
CREATE TABLE IF NOT EXISTS public.gogo_live_locations (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    entity_type TEXT NOT NULL DEFAULT 'member' CHECK (entity_type IN ('store', 'member')),
    entity_name TEXT NOT NULL,
    lat DOUBLE PRECISION NOT NULL,
    lng DOUBLE PRECISION NOT NULL,
    speed_kmh NUMERIC(5,1) DEFAULT 0,
    heading_deg INTEGER DEFAULT 0,
    accuracy_m INTEGER DEFAULT 10,
    battery_pct INTEGER DEFAULT 100,
    event_note TEXT,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5. Pins & Location Ads
CREATE TABLE IF NOT EXISTS public.gogo_pin_ads (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    title TEXT NOT NULL,
    lat DOUBLE PRECISION NOT NULL DEFAULT 13.7563,
    lng DOUBLE PRECISION NOT NULL DEFAULT 100.5018,
    radius_note TEXT DEFAULT 'รัศมี 5km',
    badge_color TEXT DEFAULT 'emerald',
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'paused', 'expired')),
    impressions INTEGER NOT NULL DEFAULT 0,
    expires_at DATE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 6. Reviews & Ratings
CREATE TABLE IF NOT EXISTS public.gogo_reviews (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_name TEXT NOT NULL,
    reviewer_name TEXT NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'hidden')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 7. Promotions & Coupons
CREATE TABLE IF NOT EXISTS public.gogo_promotions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code TEXT UNIQUE NOT NULL,
    title TEXT NOT NULL,
    discount_text TEXT,
    used_count INTEGER NOT NULL DEFAULT 0,
    max_quota INTEGER NOT NULL DEFAULT 1000,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'paused')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 8. Flagged Reports & Fake Pins
CREATE TABLE IF NOT EXISTS public.gogo_reports (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    target_title TEXT NOT NULL,
    reporter_name TEXT NOT NULL,
    reason TEXT NOT NULL,
    severity TEXT NOT NULL DEFAULT 'high' CHECK (severity IN ('high', 'medium', 'low')),
    status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'removed', 'dismissed')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 9. System Settings
CREATE TABLE IF NOT EXISTS public.gogo_settings (
    key TEXT PRIMARY KEY,
    value TEXT NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 10. Audit Logs
CREATE TABLE IF NOT EXISTS public.gogo_audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    actor TEXT NOT NULL,
    action TEXT NOT NULL,
    ip_address TEXT,
    result TEXT NOT NULL DEFAULT 'SUCCESS',
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- Enable RLS
ALTER TABLE public.gogo_profiles ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_stores ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_live_locations ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_pin_ads ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_reviews ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_promotions ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_reports ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_settings ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.gogo_audit_logs ENABLE ROW LEVEL SECURITY;

-- Service Role Full Access Policies
DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY[
        'gogo_profiles', 'gogo_categories', 'gogo_stores', 'gogo_live_locations',
        'gogo_pin_ads', 'gogo_reviews', 'gogo_promotions', 'gogo_reports',
        'gogo_settings', 'gogo_audit_logs'
    ]
    LOOP
        EXECUTE format('DROP POLICY IF EXISTS "service_role_all_%I" ON public.%I;', tbl, tbl);
        EXECUTE format('CREATE POLICY "service_role_all_%I" ON public.%I FOR ALL TO service_role USING (true) WITH CHECK (true);', tbl, tbl);
    END LOOP;
END $$;

-- Public Read Policies for Realtime Map & Storefront
DROP POLICY IF EXISTS "public_read_stores" ON public.gogo_stores;
CREATE POLICY "public_read_stores" ON public.gogo_stores FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_live_locations" ON public.gogo_live_locations;
CREATE POLICY "public_read_live_locations" ON public.gogo_live_locations FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_categories" ON public.gogo_categories;
CREATE POLICY "public_read_categories" ON public.gogo_categories FOR SELECT USING (true);

-- Seed Data
INSERT INTO public.gogo_categories (slug, name, icon, color_class, store_count) VALUES
    ('food-drink', 'ร้านอาหาร & เครื่องดื่ม', '🍜', 'bg-amber-100 text-amber-600', 240),
    ('minimart', 'สินค้าทั่วไป & มินิมาร์ท', '🛒', 'bg-blue-100 text-blue-600', 150),
    ('tourism', 'จุดน่าสนใจ & ท่องเที่ยว', '🏞️', 'bg-emerald-100 text-emerald-600', 95),
    ('repair-service', 'บริการช่าง & ซ่อมบำรุง', '🛠️', 'bg-purple-100 text-purple-600', 80)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO public.gogo_profiles (user_code, full_name, email, phone, role, status, avatar_initials) VALUES
    ('u_882910', 'สมชาย ใจดี', 'somchai@email.com', '089-999-7788', 'vendor', 'active', 'สม'),
    ('u_771920', 'นภา มีสุข', 'napha.m@email.com', '084-555-8899', 'member', 'active', 'นภ'),
    ('u_661045', 'วิชัย สุขใจ', 'wichai@email.com', '062-111-2233', 'vendor', 'active', 'วิ')
ON CONFLICT (user_code) DO NOTHING;

INSERT INTO public.gogo_stores (name, description, category_name, category_icon, owner_name, phone, lat, lng, verified_status, live_status, rating, promo_text) VALUES
    ('วิสาหกิจชุมชนวัลลภาฟาร์ม', 'ท่องเที่ยวเชิงเกษตร & โฮมสเตย์', 'สถานที่ท่องเที่ยว', '🏞️', 'สมชาย ใจดี', '089-999-7788', 15.2415, 101.0254, 'pending', 'offline', 4.7, NULL),
    ('ช่างแอร์บริการด่วน 24 ชม.', 'บริการช่างซ่อมบำรุงในพื้นที่', 'บริการช่าง & ซ่อม', '🛠️', 'วิชัย สุขใจ', '062-111-2233', 13.7563, 100.5018, 'pending', 'offline', 4.6, NULL),
    ('ร้านก๋วยเตี๋ยวเรือโกโก้ สาขาหลัก', 'ร้านอาหารพาร์ทเนอร์ยอดนิยม', 'ร้านอาหารแท้', '🍜', 'โกโก้ พาร์ทเนอร์', '081-234-5678', 13.7420, 100.5310, 'verified', 'online', 4.8, 'ลด 10% เมนูแนะนำ'),
    ('มินิมาร์ทชุมชน ดินแดง', 'สินค้าทั่วไปและของใช้ประจำวัน', 'สินค้าทั่วไป', '🛒', 'สมศรี มินิมาร์ท', '081-987-6543', 13.7610, 100.5250, 'verified', 'online', 4.9, NULL),
    ('สปาผ่อนคลายชุมชน', 'นวดแผนไทยและสปาเพื่อสุขภาพ', 'ความงาม & สปา', '💆', 'สุภาพร สปา', '084-555-8899', 13.7650, 100.4910, 'verified', 'offline', 4.5, NULL);

INSERT INTO public.gogo_promotions (code, title, discount_text, used_count, max_quota, status) VALUES
    ('GOGO2026', 'ส่วนลด 10% สำหรับสั่งซื้ออาหารพาร์ทเนอร์', 'ลด 10%', 1240, 2000, 'active')
ON CONFLICT (code) DO NOTHING;

-- Enable Realtime on live tables (ignore if publication already contains them)
DO $$
BEGIN
    BEGIN
        ALTER PUBLICATION supabase_realtime ADD TABLE public.gogo_live_locations;
    EXCEPTION WHEN duplicate_object THEN NULL;
    END;
    BEGIN
        ALTER PUBLICATION supabase_realtime ADD TABLE public.gogo_stores;
    EXCEPTION WHEN duplicate_object THEN NULL;
    END;
    BEGIN
        ALTER PUBLICATION supabase_realtime ADD TABLE public.gogo_reports;
    EXCEPTION WHEN duplicate_object THEN NULL;
    END;
END $$;
