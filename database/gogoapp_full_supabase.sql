-- ==============================================================================
-- Gold Gold Help BeCare - Full Database Creation Script (PostgreSQL / Supabase)
-- Aligned with Requirement v2.7 & Back Office Admin Dashboard v3.0
-- Usage:
--   1. Create a new Supabase project (or fresh PostgreSQL database)
--   2. Open SQL Editor and run this entire script once
-- ==============================================================================

-- Extensions
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- Helper function for auto-updating `updated_at`
CREATE OR REPLACE FUNCTION public.set_updated_at()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
BEGIN
    NEW.updated_at = timezone('utc', now());
    RETURN NEW;
END;
$$;

-- ==============================================================================
-- 1. USERS, AUTHENTICATION, DEVICES & PRIVACY
-- ==============================================================================

-- 1.1 User & User Profile
CREATE TABLE IF NOT EXISTS public.gogo_profiles (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    auth_user_id UUID UNIQUE,
    user_code TEXT UNIQUE NOT NULL,
    full_name TEXT NOT NULL,
    display_name TEXT,
    email TEXT UNIQUE,
    phone TEXT,
    avatar_url TEXT,
    avatar_initials TEXT,
    role TEXT NOT NULL DEFAULT 'member' CHECK (role IN ('member', 'vendor', 'admin', 'super_admin')),
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'suspended', 'deleted')),
    is_verified BOOLEAN NOT NULL DEFAULT false,
    preferred_lang TEXT NOT NULL DEFAULT 'th' CHECK (preferred_lang IN ('th', 'en')),
    deleted_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.2 Admin Users & Roles
CREATE TABLE IF NOT EXISTS public.gogo_admin_users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    profile_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    email TEXT UNIQUE NOT NULL,
    full_name TEXT NOT NULL,
    admin_role TEXT NOT NULL DEFAULT 'moderator' CHECK (admin_role IN ('super_admin', 'moderator', 'support', 'analyst')),
    is_active BOOLEAN NOT NULL DEFAULT true,
    last_login_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.3 User Devices (Push Notifications & New Device Login Alerts)
CREATE TABLE IF NOT EXISTS public.gogo_user_devices (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    device_token TEXT,
    platform TEXT NOT NULL CHECK (platform IN ('ios', 'android', 'web')),
    device_name TEXT,
    os_version TEXT,
    app_version TEXT,
    is_trusted BOOLEAN NOT NULL DEFAULT true,
    last_active_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.4 User Sessions
CREATE TABLE IF NOT EXISTS public.gogo_user_sessions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    device_id UUID REFERENCES public.gogo_user_devices(id) ON DELETE SET NULL,
    ip_address TEXT,
    user_agent TEXT,
    is_active BOOLEAN NOT NULL DEFAULT true,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.5 OTP Verifications
CREATE TABLE IF NOT EXISTS public.gogo_otp_verifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    target TEXT NOT NULL,
    channel TEXT NOT NULL DEFAULT 'sms' CHECK (channel IN ('sms', 'email')),
    purpose TEXT NOT NULL CHECK (purpose IN ('register', 'login', 'reset_password', 'verify_shop')),
    otp_code_hash TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    verified_at TIMESTAMPTZ,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.6 Password Resets
CREATE TABLE IF NOT EXISTS public.gogo_password_resets (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL,
    used_at TIMESTAMPTZ,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.7 User Block List
CREATE TABLE IF NOT EXISTS public.gogo_user_blocks (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    blocker_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    blocked_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    reason TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    CONSTRAINT uq_user_block UNIQUE (blocker_id, blocked_id),
    CONSTRAINT chk_no_self_block CHECK (blocker_id <> blocked_id)
);

-- 1.8 Location Sharing Permission & Privacy Settings
CREATE TABLE IF NOT EXISTS public.gogo_location_permissions (
    user_id UUID PRIMARY KEY REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    sharing_enabled BOOLEAN NOT NULL DEFAULT false,
    visibility_scope TEXT NOT NULL DEFAULT 'nearby_only' CHECK (visibility_scope IN ('public', 'friends', 'nearby_only', 'hidden')),
    fuzzy_radius_m INTEGER NOT NULL DEFAULT 250,
    share_speed BOOLEAN NOT NULL DEFAULT false,
    share_battery BOOLEAN NOT NULL DEFAULT false,
    consent_accepted_at TIMESTAMPTZ,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.9 Online Presence & Heartbeat
CREATE TABLE IF NOT EXISTS public.gogo_user_presence (
    user_id UUID PRIMARY KEY REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    is_online BOOLEAN NOT NULL DEFAULT false,
    status_text TEXT,
    last_heartbeat_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    battery_pct INTEGER CHECK (battery_pct BETWEEN 0 AND 100),
    network_type TEXT,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 1.10 Search History
CREATE TABLE IF NOT EXISTS public.gogo_search_histories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    query_text TEXT NOT NULL,
    category_slug TEXT,
    province TEXT,
    lat DOUBLE PRECISION,
    lng DOUBLE PRECISION,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 2. CATEGORIES, STORES, PINS, HOURS, CONTACTS & VERIFICATION
-- ==============================================================================

-- 2.1 Categories
CREATE TABLE IF NOT EXISTS public.gogo_categories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    parent_id UUID REFERENCES public.gogo_categories(id) ON DELETE SET NULL,
    slug TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    name_en TEXT,
    icon TEXT NOT NULL DEFAULT '🏷️',
    image_url TEXT,
    color_class TEXT NOT NULL DEFAULT 'bg-emerald-100 text-emerald-600',
    sort_order INTEGER NOT NULL DEFAULT 0,
    store_count INTEGER NOT NULL DEFAULT 0,
    is_active BOOLEAN NOT NULL DEFAULT true,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.2 Stores / Shops
CREATE TABLE IF NOT EXISTS public.gogo_stores (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    owner_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    category_id UUID REFERENCES public.gogo_categories(id) ON DELETE SET NULL,
    name TEXT NOT NULL,
    description TEXT,
    category_name TEXT NOT NULL,
    category_icon TEXT NOT NULL DEFAULT '🏪',
    owner_name TEXT NOT NULL,
    phone TEXT,
    province TEXT DEFAULT 'กรุงเทพมหานคร',
    district TEXT,
    address TEXT,
    lat DOUBLE PRECISION NOT NULL DEFAULT 13.7563,
    lng DOUBLE PRECISION NOT NULL DEFAULT 100.5018,
    cover_image_url TEXT,
    verified_status TEXT NOT NULL DEFAULT 'pending' CHECK (verified_status IN ('pending', 'verified', 'rejected')),
    verified_at TIMESTAMPTZ,
    is_recommended BOOLEAN NOT NULL DEFAULT false,
    live_status TEXT NOT NULL DEFAULT 'offline' CHECK (live_status IN ('online', 'offline')),
    is_mobile_vendor BOOLEAN NOT NULL DEFAULT false,
    rating NUMERIC(2,1) NOT NULL DEFAULT 5.0,
    review_count INTEGER NOT NULL DEFAULT 0,
    promo_text TEXT,
    tags TEXT[] DEFAULT '{}',
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.3 Store Verification Submissions
CREATE TABLE IF NOT EXISTS public.gogo_store_verifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    submitted_by UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    contact_phone TEXT,
    contact_email TEXT,
    document_urls JSONB NOT NULL DEFAULT '[]'::jsonb,
    place_image_urls JSONB NOT NULL DEFAULT '[]'::jsonb,
    status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    reviewer_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    reviewer_note TEXT,
    reviewed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.4 Store Pins
CREATE TABLE IF NOT EXISTS public.gogo_store_pins (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    pin_type TEXT NOT NULL DEFAULT 'shop' CHECK (pin_type IN ('shop', 'mobile_vendor', 'ad', 'attraction', 'checkin')),
    label TEXT NOT NULL,
    lat DOUBLE PRECISION NOT NULL,
    lng DOUBLE PRECISION NOT NULL,
    address_text TEXT,
    radius_m INTEGER NOT NULL DEFAULT 5000,
    icon_url TEXT,
    is_active BOOLEAN NOT NULL DEFAULT true,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.5 Store Gallery Images
CREATE TABLE IF NOT EXISTS public.gogo_store_images (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    image_url TEXT NOT NULL,
    caption TEXT,
    is_cover BOOLEAN NOT NULL DEFAULT false,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.6 Business Hours
CREATE TABLE IF NOT EXISTS public.gogo_store_hours (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 0 AND 6),
    open_time TIME,
    close_time TIME,
    is_closed BOOLEAN NOT NULL DEFAULT false,
    CONSTRAINT uq_store_day UNIQUE (store_id, day_of_week)
);

-- 2.7 Store Contact Channels
CREATE TABLE IF NOT EXISTS public.gogo_store_contacts (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    channel_type TEXT NOT NULL CHECK (channel_type IN ('phone', 'line', 'facebook', 'instagram', 'tiktok', 'website', 'email')),
    channel_value TEXT NOT NULL,
    channel_url TEXT,
    is_primary BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 2.8 Favorite Stores
CREATE TABLE IF NOT EXISTS public.gogo_favorite_stores (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    notify_on_promo BOOLEAN NOT NULL DEFAULT true,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    CONSTRAINT uq_favorite_store UNIQUE (user_id, store_id)
);

-- ==============================================================================
-- 3. REAL-TIME GPS STREAMING & LIVE LOCATIONS
-- ==============================================================================

CREATE TABLE IF NOT EXISTS public.gogo_live_locations (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    entity_type TEXT NOT NULL DEFAULT 'member' CHECK (entity_type IN ('store', 'member')),
    entity_name TEXT NOT NULL,
    lat DOUBLE PRECISION NOT NULL,
    lng DOUBLE PRECISION NOT NULL,
    speed_kmh NUMERIC(5,1) DEFAULT 0,
    heading_deg INTEGER DEFAULT 0,
    accuracy_m INTEGER DEFAULT 10,
    battery_pct INTEGER DEFAULT 100,
    network_type TEXT DEFAULT '4G/5G',
    alert_radius_km INTEGER DEFAULT 10,
    event_note TEXT,
    is_active BOOLEAN NOT NULL DEFAULT true,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 4. PRODUCTS, CATALOG & TOURISM ATTRACTIONS / EVENTS
-- ==============================================================================

-- 4.1 Products & Services
CREATE TABLE IF NOT EXISTS public.gogo_products (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID NOT NULL REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    category_id UUID REFERENCES public.gogo_categories(id) ON DELETE SET NULL,
    name TEXT NOT NULL,
    name_en TEXT,
    description TEXT,
    price NUMERIC(10,2) NOT NULL DEFAULT 0,
    compare_at_price NUMERIC(10,2),
    unit TEXT DEFAULT 'ชิ้น',
    item_type TEXT NOT NULL DEFAULT 'product' CHECK (item_type IN ('product', 'food_menu', 'service')),
    options_json JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_available BOOLEAN NOT NULL DEFAULT true,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 4.2 Product Images
CREATE TABLE IF NOT EXISTS public.gogo_product_images (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    product_id UUID NOT NULL REFERENCES public.gogo_products(id) ON DELETE CASCADE,
    image_url TEXT NOT NULL,
    is_primary BOOLEAN NOT NULL DEFAULT false,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 4.3 Travel Attractions, Check-ins & Tourism Events
CREATE TABLE IF NOT EXISTS public.gogo_attractions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name TEXT NOT NULL,
    description TEXT,
    category_type TEXT NOT NULL DEFAULT 'attraction' CHECK (category_type IN ('attraction', 'viewpoint', 'checkin', 'event')),
    province TEXT NOT NULL DEFAULT 'ลพบุรี',
    district TEXT,
    address TEXT,
    lat DOUBLE PRECISION NOT NULL,
    lng DOUBLE PRECISION NOT NULL,
    cover_image_url TEXT,
    event_start_date DATE,
    event_end_date DATE,
    source_ref TEXT DEFAULT 'community' CHECK (source_ref IN ('tat', 'community', 'admin')),
    is_featured BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 5. REVIEWS, AD PACKAGES, PIN ADS, PROMOTIONS & NOTIFICATIONS
-- ==============================================================================

-- 5.1 Store Reviews
CREATE TABLE IF NOT EXISTS public.gogo_reviews (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    user_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    store_name TEXT NOT NULL,
    reviewer_name TEXT NOT NULL,
    rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    image_urls JSONB NOT NULL DEFAULT '[]'::jsonb,
    status TEXT NOT NULL DEFAULT 'published' CHECK (status IN ('published', 'hidden', 'deleted')),
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5.2 Review Replies
CREATE TABLE IF NOT EXISTS public.gogo_review_replies (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    review_id UUID NOT NULL REFERENCES public.gogo_reviews(id) ON DELETE CASCADE,
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    responder_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    reply_text TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5.3 Advertisement Packages
CREATE TABLE IF NOT EXISTS public.gogo_ad_packages (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    code TEXT UNIQUE NOT NULL,
    name TEXT NOT NULL,
    description TEXT,
    duration_days INTEGER NOT NULL DEFAULT 30,
    radius_km INTEGER NOT NULL DEFAULT 5,
    price_thb NUMERIC(10,2) NOT NULL DEFAULT 0,
    max_pins INTEGER NOT NULL DEFAULT 1,
    features JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_active BOOLEAN NOT NULL DEFAULT true,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5.4 Pins & Location Ads
CREATE TABLE IF NOT EXISTS public.gogo_pin_ads (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE SET NULL,
    package_id UUID REFERENCES public.gogo_ad_packages(id) ON DELETE SET NULL,
    title TEXT NOT NULL,
    description TEXT,
    banner_url TEXT,
    link_url TEXT,
    lat DOUBLE PRECISION NOT NULL DEFAULT 13.7563,
    lng DOUBLE PRECISION NOT NULL DEFAULT 100.5018,
    radius_note TEXT DEFAULT 'รัศมี 5km',
    badge_color TEXT DEFAULT 'emerald',
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'paused', 'expired')),
    impressions INTEGER NOT NULL DEFAULT 0,
    clicks INTEGER NOT NULL DEFAULT 0,
    starts_at TIMESTAMPTZ DEFAULT timezone('utc', now()),
    expires_at DATE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5.5 Promotions & Coupons
CREATE TABLE IF NOT EXISTS public.gogo_promotions (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE CASCADE,
    code TEXT UNIQUE NOT NULL,
    title TEXT NOT NULL,
    description TEXT,
    discount_type TEXT NOT NULL DEFAULT 'percent' CHECK (discount_type IN ('percent', 'fixed', 'special')),
    discount_value NUMERIC(10,2) DEFAULT 0,
    discount_text TEXT,
    min_spend NUMERIC(10,2) DEFAULT 0,
    used_count INTEGER NOT NULL DEFAULT 0,
    max_quota INTEGER NOT NULL DEFAULT 1000,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'paused', 'expired')),
    starts_at TIMESTAMPTZ DEFAULT timezone('utc', now()),
    expires_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 5.6 Notifications
CREATE TABLE IF NOT EXISTS public.gogo_notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE SET NULL,
    notif_type TEXT NOT NULL CHECK (notif_type IN (
        'new_promo', 'new_product', 'new_review', 'pin_approved',
        'pin_rejected', 'promo_expiring', 'new_device_login',
        'password_changed', 'system_broadcast'
    )),
    title TEXT NOT NULL,
    body TEXT NOT NULL,
    payload JSONB NOT NULL DEFAULT '{}'::jsonb,
    is_read BOOLEAN NOT NULL DEFAULT false,
    read_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 6. MODERATION, REPORTS, SETTINGS & AUDIT LOGS
-- ==============================================================================

-- 6.1 Flagged Reports & Abuse Moderation
CREATE TABLE IF NOT EXISTS public.gogo_reports (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    reporter_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    target_type TEXT NOT NULL DEFAULT 'pin' CHECK (target_type IN ('pin', 'store', 'review', 'user', 'image')),
    target_id UUID,
    target_title TEXT NOT NULL,
    reporter_name TEXT NOT NULL,
    report_category TEXT NOT NULL DEFAULT 'fake_pin' CHECK (report_category IN (
        'fake_pin', 'nonexistent_shop', 'inappropriate_image', 'scam',
        'abusive_review', 'harassment', 'suspicious_account'
    )),
    reason TEXT NOT NULL,
    evidence_urls JSONB NOT NULL DEFAULT '[]'::jsonb,
    severity TEXT NOT NULL DEFAULT 'high' CHECK (severity IN ('high', 'medium', 'low')),
    status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'removed', 'dismissed')),
    resolved_by UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    resolved_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 6.2 System Settings
CREATE TABLE IF NOT EXISTS public.gogo_settings (
    key TEXT PRIMARY KEY,
    value TEXT NOT NULL,
    description TEXT,
    updated_by UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 6.3 Audit Logs
CREATE TABLE IF NOT EXISTS public.gogo_audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    actor_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    actor TEXT NOT NULL,
    action TEXT NOT NULL,
    target_table TEXT,
    target_id TEXT,
    metadata JSONB NOT NULL DEFAULT '{}'::jsonb,
    ip_address TEXT,
    result TEXT NOT NULL DEFAULT 'SUCCESS',
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 7. PHASE 3 COMMERCIAL PLATFORM TABLES (ORDERS & LOYALTY)
-- ==============================================================================

-- 7.1 Orders / Queue Bookings
CREATE TABLE IF NOT EXISTS public.gogo_orders (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    order_no TEXT UNIQUE NOT NULL,
    buyer_id UUID REFERENCES public.gogo_profiles(id) ON DELETE SET NULL,
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE SET NULL,
    promotion_id UUID REFERENCES public.gogo_promotions(id) ON DELETE SET NULL,
    subtotal NUMERIC(10,2) NOT NULL DEFAULT 0,
    discount_amount NUMERIC(10,2) NOT NULL DEFAULT 0,
    delivery_fee NUMERIC(10,2) NOT NULL DEFAULT 0,
    total_amount NUMERIC(10,2) NOT NULL DEFAULT 0,
    payment_method TEXT DEFAULT 'cash' CHECK (payment_method IN ('cash', 'promptpay', 'card', 'wallet')),
    payment_status TEXT NOT NULL DEFAULT 'pending' CHECK (payment_status IN ('pending', 'paid', 'failed', 'refunded')),
    order_status TEXT NOT NULL DEFAULT 'pending' CHECK (order_status IN ('pending', 'confirmed', 'preparing', 'delivering', 'completed', 'cancelled')),
    delivery_address TEXT,
    delivery_lat DOUBLE PRECISION,
    delivery_lng DOUBLE PRECISION,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now()),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- 7.2 Order Items
CREATE TABLE IF NOT EXISTS public.gogo_order_items (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    order_id UUID NOT NULL REFERENCES public.gogo_orders(id) ON DELETE CASCADE,
    product_id UUID REFERENCES public.gogo_products(id) ON DELETE SET NULL,
    product_name TEXT NOT NULL,
    quantity INTEGER NOT NULL DEFAULT 1 CHECK (quantity > 0),
    unit_price NUMERIC(10,2) NOT NULL DEFAULT 0,
    options_json JSONB NOT NULL DEFAULT '{}'::jsonb,
    line_total NUMERIC(10,2) NOT NULL DEFAULT 0
);

-- 7.3 Loyalty Points Ledger
CREATE TABLE IF NOT EXISTS public.gogo_loyalty_points (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID NOT NULL REFERENCES public.gogo_profiles(id) ON DELETE CASCADE,
    store_id UUID REFERENCES public.gogo_stores(id) ON DELETE SET NULL,
    order_id UUID REFERENCES public.gogo_orders(id) ON DELETE SET NULL,
    points_delta INTEGER NOT NULL,
    reason TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT timezone('utc', now())
);

-- ==============================================================================
-- 8. INDEXES FOR GEO-BOUNDS, REALTIME & SEARCH PERFORMANCE
-- ==============================================================================

CREATE INDEX IF NOT EXISTS idx_gogo_profiles_role_status ON public.gogo_profiles(role, status);
CREATE INDEX IF NOT EXISTS idx_gogo_stores_geo ON public.gogo_stores(lat, lng);
CREATE INDEX IF NOT EXISTS idx_gogo_stores_status ON public.gogo_stores(verified_status, live_status);
CREATE INDEX IF NOT EXISTS idx_gogo_stores_province ON public.gogo_stores(province);
CREATE INDEX IF NOT EXISTS idx_gogo_store_pins_geo ON public.gogo_store_pins(lat, lng) WHERE is_active = true;
CREATE INDEX IF NOT EXISTS idx_gogo_live_locations_geo ON public.gogo_live_locations(lat, lng) WHERE is_active = true;
CREATE INDEX IF NOT EXISTS idx_gogo_live_locations_updated ON public.gogo_live_locations(updated_at DESC);
CREATE INDEX IF NOT EXISTS idx_gogo_products_store ON public.gogo_products(store_id) WHERE is_available = true;
CREATE INDEX IF NOT EXISTS idx_gogo_reviews_store ON public.gogo_reviews(store_id, status);
CREATE INDEX IF NOT EXISTS idx_gogo_notifications_user ON public.gogo_notifications(user_id, is_read, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_gogo_reports_status ON public.gogo_reports(status, severity);
CREATE INDEX IF NOT EXISTS idx_gogo_audit_logs_created ON public.gogo_audit_logs(created_at DESC);

-- ==============================================================================
-- 9. UPDATED_AT TRIGGERS
-- ==============================================================================

DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY[
        'gogo_profiles', 'gogo_admin_users', 'gogo_location_permissions',
        'gogo_user_presence', 'gogo_categories', 'gogo_stores', 'gogo_store_pins',
        'gogo_products', 'gogo_attractions', 'gogo_reviews', 'gogo_review_replies',
        'gogo_pin_ads', 'gogo_promotions', 'gogo_orders'
    ]
    LOOP
        EXECUTE format('DROP TRIGGER IF EXISTS trg_%I_updated_at ON public.%I;', tbl, tbl);
        EXECUTE format(
            'CREATE TRIGGER trg_%I_updated_at BEFORE UPDATE ON public.%I FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();',
            tbl, tbl
        );
    END LOOP;
END $$;

-- ==============================================================================
-- 10. ROW LEVEL SECURITY (RLS) POLICIES
-- ==============================================================================

DO $$
DECLARE
    tbl TEXT;
BEGIN
    FOREACH tbl IN ARRAY ARRAY[
        'gogo_profiles', 'gogo_admin_users', 'gogo_user_devices', 'gogo_user_sessions',
        'gogo_otp_verifications', 'gogo_password_resets', 'gogo_user_blocks',
        'gogo_location_permissions', 'gogo_user_presence', 'gogo_search_histories',
        'gogo_categories', 'gogo_stores', 'gogo_store_verifications', 'gogo_store_pins',
        'gogo_store_images', 'gogo_store_hours', 'gogo_store_contacts', 'gogo_favorite_stores',
        'gogo_live_locations', 'gogo_products', 'gogo_product_images', 'gogo_attractions',
        'gogo_reviews', 'gogo_review_replies', 'gogo_ad_packages', 'gogo_pin_ads',
        'gogo_promotions', 'gogo_notifications', 'gogo_reports', 'gogo_settings',
        'gogo_audit_logs', 'gogo_orders', 'gogo_order_items', 'gogo_loyalty_points'
    ]
    LOOP
        EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY;', tbl);
        EXECUTE format('DROP POLICY IF EXISTS "service_role_all_%I" ON public.%I;', tbl, tbl);
        EXECUTE format('CREATE POLICY "service_role_all_%I" ON public.%I FOR ALL TO service_role USING (true) WITH CHECK (true);', tbl, tbl);
    END LOOP;
END $$;

-- Public Read Policies for Map, Categories, Stores, Products & Attractions
DROP POLICY IF EXISTS "public_read_categories" ON public.gogo_categories;
CREATE POLICY "public_read_categories" ON public.gogo_categories FOR SELECT USING (is_active = true);

DROP POLICY IF EXISTS "public_read_stores" ON public.gogo_stores;
CREATE POLICY "public_read_stores" ON public.gogo_stores FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_store_pins" ON public.gogo_store_pins;
CREATE POLICY "public_read_store_pins" ON public.gogo_store_pins FOR SELECT USING (is_active = true);

DROP POLICY IF EXISTS "public_read_store_images" ON public.gogo_store_images;
CREATE POLICY "public_read_store_images" ON public.gogo_store_images FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_store_hours" ON public.gogo_store_hours;
CREATE POLICY "public_read_store_hours" ON public.gogo_store_hours FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_store_contacts" ON public.gogo_store_contacts;
CREATE POLICY "public_read_store_contacts" ON public.gogo_store_contacts FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_live_locations" ON public.gogo_live_locations;
CREATE POLICY "public_read_live_locations" ON public.gogo_live_locations FOR SELECT USING (is_active = true);

DROP POLICY IF EXISTS "public_read_products" ON public.gogo_products;
CREATE POLICY "public_read_products" ON public.gogo_products FOR SELECT USING (is_available = true);

DROP POLICY IF EXISTS "public_read_attractions" ON public.gogo_attractions;
CREATE POLICY "public_read_attractions" ON public.gogo_attractions FOR SELECT USING (true);

DROP POLICY IF EXISTS "public_read_reviews" ON public.gogo_reviews;
CREATE POLICY "public_read_reviews" ON public.gogo_reviews FOR SELECT USING (status = 'published');

DROP POLICY IF EXISTS "public_read_pin_ads" ON public.gogo_pin_ads;
CREATE POLICY "public_read_pin_ads" ON public.gogo_pin_ads FOR SELECT USING (status = 'active');

-- ==============================================================================
-- 11. REALTIME PUBLICATION (FOR SUPABASE REALTIME CHANNELS)
-- ==============================================================================

DO $$
DECLARE
    rt_tbl TEXT;
BEGIN
    FOREACH rt_tbl IN ARRAY ARRAY[
        'gogo_live_locations', 'gogo_user_presence', 'gogo_stores',
        'gogo_store_pins', 'gogo_notifications', 'gogo_reports'
    ]
    LOOP
        BEGIN
            EXECUTE format('ALTER PUBLICATION supabase_realtime ADD TABLE public.%I;', rt_tbl);
        EXCEPTION WHEN duplicate_object THEN NULL;
        END;
    END LOOP;
END $$;

-- ==============================================================================
-- 12. INITIAL SEED DATA
-- ==============================================================================

INSERT INTO public.gogo_categories (slug, name, name_en, icon, color_class, sort_order, store_count) VALUES
    ('food-drink', 'ร้านอาหาร & เครื่องดื่ม', 'Food & Beverage', '🍜', 'bg-amber-100 text-amber-600', 1, 240),
    ('minimart', 'สินค้าทั่วไป & มินิมาร์ท', 'Minimart & Retail', '🛒', 'bg-blue-100 text-blue-600', 2, 150),
    ('tourism', 'จุดน่าสนใจ & ท่องเที่ยว', 'Attractions & Travel', '🏞️', 'bg-emerald-100 text-emerald-600', 3, 95),
    ('repair-service', 'บริการช่าง & ซ่อมบำรุง', 'Repair & Maintenance', '🛠️', 'bg-purple-100 text-purple-600', 4, 80),
    ('laundry-spa', 'ซักรีด & นวด/สปา', 'Laundry & Wellness', '💆', 'bg-pink-100 text-pink-600', 5, 45)
ON CONFLICT (slug) DO NOTHING;

INSERT INTO public.gogo_profiles (user_code, full_name, display_name, email, phone, role, status, is_verified, avatar_initials) VALUES
    ('u_000001', 'Super Admin', 'Super Admin', 'admin@becare.go.th', '080-000-0001', 'super_admin', 'active', true, 'AD'),
    ('u_882910', 'สมชาย ใจดี', 'สมชาย ฟาร์ม', 'somchai@email.com', '089-999-7788', 'vendor', 'active', true, 'สม'),
    ('u_771920', 'นภา มีสุข', 'นภา', 'napha.m@email.com', '084-555-8899', 'member', 'active', true, 'นภ'),
    ('u_661045', 'วิชัย สุขใจ', 'ช่างวิชัย', 'wichai@email.com', '062-111-2233', 'vendor', 'active', false, 'วิ')
ON CONFLICT (user_code) DO NOTHING;

INSERT INTO public.gogo_admin_users (email, full_name, admin_role, is_active) VALUES
    ('admin@becare.go.th', 'Super Admin', 'super_admin', true)
ON CONFLICT (email) DO NOTHING;

INSERT INTO public.gogo_stores (name, description, category_name, category_icon, owner_name, phone, province, lat, lng, verified_status, is_recommended, live_status, is_mobile_vendor, rating, promo_text) VALUES
    ('วิสาหกิจชุมชนวัลลภาฟาร์ม', 'ท่องเที่ยวเชิงเกษตร & โฮมสเตย์', 'สถานที่ท่องเที่ยว', '🏞️', 'สมชาย ใจดี', '089-999-7788', 'ลพบุรี', 15.2415, 101.0254, 'pending', false, 'offline', false, 4.7, NULL),
    ('ช่างแอร์บริการด่วน 24 ชม.', 'บริการช่างซ่อมบำรุงในพื้นที่', 'บริการช่าง & ซ่อม', '🛠️', 'วิชัย สุขใจ', '062-111-2233', 'กรุงเทพมหานคร', 13.7563, 100.5018, 'pending', false, 'offline', true, 4.6, NULL),
    ('ร้านก๋วยเตี๋ยวเรือโกโก้ สาขาหลัก', 'ร้านอาหารพาร์ทเนอร์ยอดนิยม', 'ร้านอาหารแท้', '🍜', 'โกโก้ พาร์ทเนอร์', '081-234-5678', 'กรุงเทพมหานคร', 13.7420, 100.5310, 'verified', true, 'online', true, 4.8, 'ลด 10% เมนูแนะนำ'),
    ('มินิมาร์ทชุมชน ดินแดง', 'สินค้าทั่วไปและของใช้ประจำวัน', 'สินค้าทั่วไป', '🛒', 'สมศรี มินิมาร์ท', '081-987-6543', 'กรุงเทพมหานคร', 13.7610, 100.5250, 'verified', true, 'online', false, 4.9, NULL),
    ('สปาผ่อนคลายชุมชน', 'นวดแผนไทยและสปาเพื่อสุขภาพ', 'ความงาม & สปา', '💆', 'สุภาพร สปา', '084-555-8899', 'กรุงเทพมหานคร', 13.7650, 100.4910, 'verified', false, 'offline', false, 4.5, NULL);

INSERT INTO public.gogo_ad_packages (code, name, description, duration_days, radius_km, price_thb, max_pins) VALUES
    ('PKG_STARTER_7D', 'แพ็กเกจเริ่มต้น 7 วัน', 'ปักหมุดโฆษณารัศมี 3 กม. นาน 7 วัน', 7, 3, 199.00, 1),
    ('PKG_COMMUNITY_30D', 'แพ็กเกจชุมชน 30 วัน', 'ปักหมุดโฆษณารัศมี 5 กม. พร้อมป้ายโปรโมชั่น', 30, 5, 599.00, 3),
    ('PKG_PROVINCE_30D', 'แพ็กเกจเด่นประจำจังหวัด 30 วัน', 'แสดงแบนเนอร์แนะนำรัศมี 30 กม.', 30, 30, 1490.00, 5)
ON CONFLICT (code) DO NOTHING;

INSERT INTO public.gogo_promotions (code, title, description, discount_type, discount_value, discount_text, used_count, max_quota, status) VALUES
    ('GOGO2026', 'ส่วนลด 10% สำหรับสั่งซื้ออาหารพาร์ทเนอร์', 'ใช้ได้กับร้านอาหาร Verified ในชุมชน', 'percent', 10, 'ลด 10%', 1240, 2000, 'active')
ON CONFLICT (code) DO NOTHING;

INSERT INTO public.gogo_attractions (name, description, category_type, province, district, lat, lng, source_ref, is_featured) VALUES
    ('วัดเสาธงทอง พระอารามหลวง', 'สถานที่สำคัญทางประวัติศาสตร์ใจกลางเมืองลพบุรี', 'attraction', 'ลพบุรี', 'เมืองลพบุรี', 14.8012, 100.6184, 'tat', true),
    ('สวนรุกขชาติวังก้านเหลือง', 'น้ำตกธรรมชาติและจุดพักผ่อนชุมชน อ.ชัยบาดาล', 'viewpoint', 'ลพบุรี', 'ชัยบาดาล', 15.2255, 101.0731, 'tat', true);

INSERT INTO public.gogo_settings (key, value, description) VALUES
    ('gps_interval_sec', '3', 'ความถี่ในการอัปเดต GPS (วินาที)'),
    ('gps_accuracy_m', '15', 'ระยะคลาดเคลื่อนพิกัดยอมรับได้ (เมตร)'),
    ('presence_timeout_sec', '60', 'เวลาตัดสถานะ Offline เมื่อขาด Heartbeat (วินาที)'),
    ('default_fuzzy_radius_m', '250', 'ระยะเบลอพิกัดสาธารณะเพื่อความเป็นส่วนตัว (เมตร)')
ON CONFLICT (key) DO NOTHING;
