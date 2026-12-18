-- ============================================================================
-- RONGKORI ("Color Your Imagination")
-- Initial Bilingual Seed Data (Bengali + English)
-- NOTE: No default admin account or password is inserted here for security.
-- Create your first Super Admin via the secure installation guide / setup step.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+06:00';

-- ----------------------------------------------------------------------------
-- 1. Admin Roles & Permissions
-- ----------------------------------------------------------------------------
INSERT INTO `admin_roles` (`slug`, `name_en`, `name_bn`, `description`) VALUES
('super_admin', 'Super Administrator', 'সুপার অ্যাডমিন', 'Full system access including settings, staff, and backups'),
('store_manager', 'Store Manager', 'স্টোর ম্যানেজার', 'Manage catalog, inventory, orders, payments, and customers'),
('fulfillment_staff', 'Fulfillment & POD Staff', 'ফুলফিলমেন্ট ও পিওডি স্টাফ', 'Manage POD tasks, quality checks, and courier dispatches')
ON DUPLICATE KEY UPDATE `name_en` = VALUES(`name_en`), `name_bn` = VALUES(`name_bn`);

INSERT IGNORE INTO `admin_role_permissions` (`role_id`, `permission_key`)
SELECT `id`, 'manage_all' FROM `admin_roles` WHERE `slug` = 'super_admin';

INSERT IGNORE INTO `admin_role_permissions` (`role_id`, `permission_key`)
SELECT `id`, 'manage_catalog' FROM `admin_roles` WHERE `slug` IN ('store_manager');
INSERT IGNORE INTO `admin_role_permissions` (`role_id`, `permission_key`)
SELECT `id`, 'manage_orders' FROM `admin_roles` WHERE `slug` IN ('store_manager');
INSERT IGNORE INTO `admin_role_permissions` (`role_id`, `permission_key`)
SELECT `id`, 'verify_payments' FROM `admin_roles` WHERE `slug` IN ('store_manager');
INSERT IGNORE INTO `admin_role_permissions` (`role_id`, `permission_key`)
SELECT `id`, 'manage_fulfillment' FROM `admin_roles` WHERE `slug` IN ('store_manager', 'fulfillment_staff');

-- ----------------------------------------------------------------------------
-- 2. Default Site Settings (Editable from Admin Dashboard)
-- ----------------------------------------------------------------------------
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('brand_name_bn', 'রংকরি', 'brand'),
('brand_name_en', 'RONGKORI', 'brand'),
('tagline_bn', 'রঙে রাঙাও তোমার কল্পনা', 'brand'),
('tagline_en', 'Color Your Imagination', 'brand'),
('default_language', 'bn', 'localization'),
('currency_symbol', '৳', 'localization'),
('currency_code', 'BDT', 'localization'),
('contact_phone', '+880 1700-000000', 'contact'),
('whatsapp_number', '+880 1700-000000', 'contact'),
('contact_email', 'hello@rongkori.com', 'contact'),
('business_address_bn', 'বাড়ি ১২, রোড ৫, ধানমন্ডি, ঢাকা-১২০৫, বাংলাদেশ', 'contact'),
('business_address_en', 'House 12, Road 5, Dhanmondi, Dhaka-1205, Bangladesh', 'contact'),
('facebook_url', 'https://facebook.com/rongkori', 'social'),
('instagram_url', 'https://instagram.com/rongkori', 'social'),
('youtube_url', '', 'social'),
('shipping_inside_dhaka', '60.00', 'shipping'),
('shipping_outside_dhaka', '120.00', 'shipping'),
('free_shipping_threshold', '1200.00', 'shipping'),
('estimated_delivery_dhaka_bn', '১-২ কর্মদিবস', 'shipping'),
('estimated_delivery_dhaka_en', '1-2 business days', 'shipping'),
('estimated_delivery_outside_bn', '৩-৫ কর্মদিবস', 'shipping'),
('estimated_delivery_outside_en', '3-5 business days', 'shipping'),
('bkash_number', '01700-000000 (Personal / Merchant)', 'payment'),
('bkash_instructions_bn', 'বিকাশ অ্যাপ থেকে "Send Money" বা "Payment" অপশনে গিয়ে প্রদত্ত নম্বরে মোট টাকা পাঠান এবং নিচে ট্রানজেকশন আইডি (TrxID) দিন।', 'payment'),
('bkash_instructions_en', 'Send the payable amount via bKash Send Money / Payment to the number above and enter your Transaction ID (TrxID) below.', 'payment'),
('nagad_number', '01700-000000 (Personal)', 'payment'),
('nagad_instructions_bn', 'নগদ অ্যাপ থেকে প্রদত্ত নম্বরে মোট টাকা পাঠিয়ে নিচে ট্রানজেকশন আইডি (TrxID) জমা দিন।', 'payment'),
('nagad_instructions_en', 'Send the payable amount via Nagad to the number above and submit your Transaction ID (TrxID) below.', 'payment'),
('bank_details_bn', 'ব্যাংকের নাম: ডাচ-বাংলা ব্যাংক | অ্যাকাউন্ট নাম: RONGKORI | অ্যাকাউন্ট নম্বর: 0000-0000-0000 | ব্রাঞ্চ: ধানমন্ডি', 'payment'),
('bank_details_en', 'Bank: Dutch-Bangla Bank | Account Name: RONGKORI | Account No: 0000-0000-0000 | Branch: Dhanmondi', 'payment'),
('promo_banner_active', '1', 'banner'),
('promo_banner_bn', '১২০০ টাকার বেশি অর্ডারে সারা বাংলাদেশে ফ্রি ডেলিভারি!', 'banner'),
('promo_banner_en', 'Free delivery all over Bangladesh on orders above ৳1,200!', 'banner'),
('footer_about_bn', 'রংকরি বাংলাদেশের শিশু ও সৃজনশীল মননের জন্য প্রিমিয়াম প্রিন্টেড কালারিং বই প্রকাশ করে। মোটা কাগজ ও স্পষ্ট রেখাচিত্র শিশুদের রঙের ভুবনকে করে আরও আনন্দময়।', 'footer'),
('footer_about_en', 'RONGKORI publishes premium printed coloring books in Bangladesh crafted with thick acid-free paper and joyful illustrations to spark every child’s imagination.', 'footer')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- ----------------------------------------------------------------------------
-- 3. Categories (4 Curated Coloring Book Categories)
-- ----------------------------------------------------------------------------
INSERT INTO `categories` (`slug`, `name_bn`, `name_en`, `description_bn`, `description_en`, `sort_order`, `is_active`) VALUES
('animals-nature', 'প্রাণী ও প্রকৃতি', 'Animals & Nature', 'মিষ্টি প্রাণী, পাখি ও প্রকৃতির রঙিন জগৎ', 'Adorable animals, birds, and peaceful nature scenes', 1, 1),
('bengali-heritage', 'বাংলার ঐতিহ্য ও উৎসব', 'Bengali Heritage & Festivals', 'গ্রামবাংলা, পহেলা বৈশাখ, নৌকা ও লোকশিল্পের চিত্রমালা', 'Rural Bengal, Pohela Boishakh, boats, and folk motifs', 2, 1),
('space-adventure', 'মহাকাশ ও অ্যাডভেঞ্চার', 'Space & Adventure', 'রকেট, গ্রহ, ডাইনোসর ও কল্পনার অভিযান', 'Rockets, planets, dinosaurs, and imaginative quests', 3, 1),
('mandala-mindfulness', 'ম্যান্ডালা ও মাইন্ডফুলনেস', 'Mandala & Mindfulness', 'বড়দের ও কিশোরদের মানসিক প্রশান্তির জন্য সূক্ষ্ম নকশা', 'Intricate mindful patterns for teens and adults', 4, 1)
ON DUPLICATE KEY UPDATE `name_bn` = VALUES(`name_bn`), `name_en` = VALUES(`name_en`);

-- ----------------------------------------------------------------------------
-- 4. Sample Physical Coloring Books (Own Stock + Print-on-Demand)
-- ----------------------------------------------------------------------------
INSERT INTO `products` (
    `uuid`, `category_id`, `sku`, `slug`, `title_bn`, `title_en`,
    `short_desc_bn`, `short_desc_en`, `full_desc_bn`, `full_desc_en`,
    `age_group`, `page_count`, `book_size`, `binding_type`, `paper_type`,
    `printing_style`, `regular_price`, `discounted_price`, `fulfillment_type`,
    `status`, `is_featured`, `is_new_arrival`, `sales_count`
) VALUES
(
    '11111111-1111-4111-8111-111111111101',
    (SELECT `id` FROM `categories` WHERE `slug` = 'animals-nature' LIMIT 1),
    'RK-ANM-001', 'cute-baby-penguins',
    'মিষ্টি ছানা পেঙ্গুইন কালারিং বই', 'Cute Baby Penguins Coloring Book',
    '৩ থেকে ৬ বছর বয়সী শিশুদের জন্য বড় ও স্পষ্ট রেখাচিত্রের ৩২ পাতার প্রিন্টেড কালারিং বই।',
    '32-page bold-line printed coloring book crafted especially for little hands aged 3 to 6.',
    'তুষার দেশের আদুরে পেঙ্গুইন ছানাদের মজার গল্প ও ৩২টি বড় আকৃতির কালারিং পাতা। একপাশে প্রিন্ট করা ১৬০ জিএসএম মোটা কাগজ যাতে রঙ করলে অপর পাশে দাগ না লাগে।',
    'Join adorable baby penguins in playful snowy scenes across 32 large-format pages printed single-sided on thick 160 GSM paper to prevent bleed-through.',
    '3-5', 32, 'A4 (8.27 x 11.69 in)', 'Saddle Stitch', '160 GSM Thick Offset',
    'single_sided', 280.00, 240.00, 'own_stock', 'published', 1, 1, 48
),
(
    '11111111-1111-4111-8111-111111111102',
    (SELECT `id` FROM `categories` WHERE `slug` = 'bengali-heritage' LIMIT 1),
    'RK-BNG-002', 'amar-sonar-bangla-coloring',
    'আমার সোনার বাংলা — গ্রামবাংলার রঙতুলি', 'Amar Sonar Bangla — Heritage Coloring Book',
    'নদী, পালতোলা নৌকা, শাপলা ও লোকজ নকশার ৪৮ পাতার বিশেষ সংস্করণ।',
    '48-page special edition featuring rivers, sailboats, water lilies, and Bengali folk art.',
    'শিশুদের নিজের দেশের ঐতিহ্য ও প্রকৃতির সাথে পরিচয় করিয়ে দেওয়ার জন্য চমৎকার একটি প্রিন্টেড কালারিং বই। রঙ করার পাশাপাশি প্রতিটি পাতায় রয়েছে ছোট্ট বাংলা ও ইংরেজি ক্যাপশন।',
    'Introduce children to Bangladeshi heritage, rivers, folk motifs, and rural festivals with bilingual captions on every single-sided 150 GSM page.',
    '6-8', 48, '8.5 x 11 in', 'Perfect Bound Softcover', '150 GSM Art Offset',
    'single_sided', 360.00, 320.00, 'own_stock', 'published', 1, 1, 64
),
(
    '11111111-1111-4111-8111-111111111103',
    (SELECT `id` FROM `categories` WHERE `slug` = 'space-adventure' LIMIT 1),
    'RK-SPC-003', 'little-astronaut-space-journey',
    'ছোট্ট নভোচারীর মহাকাশ ভ্রমণ', 'Little Astronaut Space Journey',
    'গ্রহ, নক্ষত্র, রকেট ও মহাকাশযানের ৪০ পাতার রোমাঞ্চকর কালারিং বই।',
    '40-page space adventure packed with rockets, friendly planets, and starships.',
    'কল্পনার রকেটে চড়ে সৌরজগৎ ঘুরে দেখার দারুণ সুযোগ! ৬ থেকে ১০ বছর বয়সী শিশুদের সৃজনশীলতা ও মহাকাশ কৌতূহল বাড়াতে দারুণ কার্যকর।',
    'Blast off across the solar system! Designed for ages 6–10 with crisp outlines, fun planet facts, and thick single-sided pages ready for crayons or markers.',
    '6-8', 40, 'A4 (8.27 x 11.69 in)', 'Saddle Stitch', '140 GSM Offset',
    'single_sided', 320.00, NULL, 'pod', 'published', 1, 0, 31
),
(
    '11111111-1111-4111-8111-111111111104',
    (SELECT `id` FROM `categories` WHERE `slug` = 'mandala-mindfulness' LIMIT 1),
    'RK-MND-004', 'serene-floral-mandalas',
    'প্রশান্তির ফুল ও ম্যান্ডালা', 'Serene Floral Mandalas',
    'কিশোর ও বড়দের মানসিক প্রশান্তির জন্য ৫০টি সূক্ষ্ম ম্যান্ডালা নকশা।',
    '50 intricate floral mandala illustrations for teens and adults seeking calm focus.',
    'দৈনন্দিন ব্যস্ততার মাঝে একটু প্রশান্তি পেতে ৫০টি হাতে-আঁকা ফ্লোরাল ও জ্যামিতিক ম্যান্ডালা। প্রিমিয়াম ১৬০ জিএসএম কাগজ জেল পেন ও কালার পেন্সিলের জন্য আদর্শ।',
    'Unwind with 50 hand-drawn botanical and geometric mandalas printed single-sided on 160 GSM archival-feel paper ideal for gel pens and colored pencils.',
    'teens-adults', 50, '8.5 x 8.5 in Square', 'Perfect Bound Matte', '160 GSM Premium Offset',
    'single_sided', 450.00, 390.00, 'pod', 'published', 1, 1, 29
),
(
    '11111111-1111-4111-8111-111111111105',
    (SELECT `id` FROM `categories` WHERE `slug` = 'animals-nature' LIMIT 1),
    'RK-ANM-005', 'sundarbans-wildlife-friends',
    'সুন্দরবনের বন্যপ্রাণী বন্ধু', 'Sundarbans Wildlife Friends',
    'রয়েল বেঙ্গল টাইগার, হরিণ ও বনের বন্ধুদের নিয়ে ২৪ পাতার প্রথম কালারিং বই।',
    '24-page beginner coloring book featuring the Royal Bengal Tiger, spotted deer, and forest friends.',
    'সুন্দরবনের প্রাণীদের ভালোবাসতে শেখানোর জন্য সহজ ও মোটা দাগের ছবি। ৩-৫ বছর বয়সীদের হাতের গ্রিপ ও রঙ চেনার দক্ষতা বাড়ায়।',
    'Chunky, friendly outlines of Sundarbans animals tailored for toddlers and preschoolers building early motor skills and color recognition.',
    '3-5', 24, '8 x 10 in', 'Saddle Stitch', '150 GSM Offset',
    'single_sided', 220.00, 195.00, 'own_stock', 'published', 0, 1, 52
),
(
    '11111111-1111-4111-8111-111111111106',
    (SELECT `id` FROM `categories` WHERE `slug` = 'space-adventure' LIMIT 1),
    'RK-SPC-006', 'happy-dinosaurs-world',
    'হাসিখুশি ডাইনোসরদের জগৎ', 'Happy Dinosaurs World',
    'টি-রেক্স, ট্রাইসেরাটপস ও প্রাগৈতিহাসিক প্রকৃতির ৩৬ পাতার বই।',
    '36 pages of cheerful dinosaurs, volcanoes, and lush prehistoric landscapes.',
    'ডাইনোসরপ্রেমী শিশুদের জন্য ৩৬টি মজার দৃশ্য। প্রতিটি পৃষ্ঠা আলাদা ফ্রেমে সাজানো যেন রঙ করার পর দেয়ালে টাঙানো যায়।',
    '36 playful prehistoric scenes with clean tear-friendly framing so young artists can proudly display their finished artwork.',
    '9-12', 36, 'A4 (8.27 x 11.69 in)', 'Perfect Bound Softcover', '140 GSM Offset',
    'single_sided', 300.00, NULL, 'own_stock', 'published', 0, 0, 19
)
ON DUPLICATE KEY UPDATE `title_bn` = VALUES(`title_bn`), `title_en` = VALUES(`title_en`);

INSERT INTO `inventory` (`product_id`, `stock_quantity`, `reserved_quantity`, `low_stock_threshold`)
SELECT `id`,
       CASE WHEN `fulfillment_type` = 'own_stock' THEN 35 ELSE 0 END,
       0,
       5
FROM `products`
ON DUPLICATE KEY UPDATE `low_stock_threshold` = VALUES(`low_stock_threshold`);

-- ----------------------------------------------------------------------------
-- 5. Printing Partners & Couriers
-- ----------------------------------------------------------------------------
INSERT INTO `printing_partners` (`name`, `contact_person`, `mobile`, `address`, `notes`, `is_active`) VALUES
('Dhaka Color Press', 'Kamrul Hasan', '01811-000001', 'Fakirapool, Motijheel, Dhaka', 'Specializes in 160 GSM offset single-sided books', 1),
('Nilkhet Print Hub', 'Tariqul Islam', '01911-000002', 'Nilkhet Printing Market, Dhaka', 'Fast turnaround for small-batch POD orders', 1);

INSERT INTO `couriers` (`name`, `tracking_url_template`, `contact_number`, `is_active`) VALUES
('Steadfast Courier', 'https://steadfast.com.bd/t/{tracking_number}', '09678-045045', 1),
('Pathao Courier', 'https://merchant.pathao.com/tracking?consignment_id={tracking_number}', '09610-003030', 1),
('RedX', 'https://redx.com.bd/track-global-parcel/?trackingId={tracking_number}', '09610-007339', 1);

-- ----------------------------------------------------------------------------
-- 6. Sample Coupon
-- ----------------------------------------------------------------------------
INSERT INTO `coupons` (`code`, `discount_type`, `discount_value`, `min_order_amount`, `max_discount_amount`, `usage_limit`, `per_customer_limit`, `is_active`) VALUES
('RONG10', 'percentage', 10.00, 500.00, 150.00, 500, 2, 1)
ON DUPLICATE KEY UPDATE `is_active` = VALUES(`is_active`);

-- ----------------------------------------------------------------------------
-- 7. Sample Customer Reviews
-- ----------------------------------------------------------------------------
INSERT INTO `customer_reviews` (`product_id`, `reviewer_name`, `reviewer_location`, `rating`, `review_bn`, `review_en`, `is_featured`, `is_approved`) VALUES
((SELECT `id` FROM `products` WHERE `slug` = 'cute-baby-penguins' LIMIT 1), 'সাদিয়া আফরিন', 'ধানমন্ডি, ঢাকা', 5, 'কাগজের মান অসাধারণ! আমার ৪ বছরের মেয়ে মার্কার দিয়ে রঙ করেছে, একদমই পেছনে দাগ লাগেনি।', 'Amazing paper quality! My 4-year-old daughter used markers and nothing bled through.', 1, 1),
((SELECT `id` FROM `products` WHERE `slug` = 'amar-sonar-bangla-coloring' LIMIT 1), 'তানভীর আহমেদ', 'চট্টগ্রাম', 5, 'বাংলার ঐতিহ্য নিয়ে এমন সুন্দর কালারিং বই আগে দেখিনি। প্যাকেজিং ও ডেলিভারি খুব দ্রুত ছিল।', 'Never seen such a thoughtful coloring book on Bengali heritage. Fast delivery and neat packaging.', 1, 1),
((SELECT `id` FROM `products` WHERE `slug` = 'serene-floral-mandalas' LIMIT 1), 'নুসরাত জাহান', 'উত্তরা, ঢাকা', 5, 'অফিসের কাজের পর রিল্যাক্স করার জন্য অসাধারণ। প্রিন্ট কোয়ালিটি সত্যিই প্রিমিয়াম।', 'Perfect for relaxing after work. The print clarity and paper thickness feel truly premium.', 1, 1);

-- ----------------------------------------------------------------------------
-- 8. Editable Static Pages (About, Contact, FAQ, Policies)
-- ----------------------------------------------------------------------------
INSERT INTO `static_pages` (`slug`, `title_bn`, `title_en`, `content_bn`, `content_en`, `is_published`) VALUES
('about-us', 'আমাদের সম্পর্কে', 'About Us',
 '<p><strong>রংকরি (RONGKORI)</strong> বাংলাদেশের একটি নিবেদিত শিশুতোষ ও সৃজনশীল প্রিন্টেড কালারিং বইয়ের ব্র্যান্ড। আমাদের লক্ষ্য প্রতিটি শিশুর কল্পনার জগৎকে স্ক্রিন থেকে দূরে এনে কাগজ ও রঙের আনন্দে ভরিয়ে তোলা।</p><p>আমাদের প্রতিটি বইয়ে ব্যবহৃত হয় মোটা ১৬০ জিএসএম পর্যন্ত অফসেট কাগজ, যাতে ক্রেয়ন, পেন্সিল বা মার্কার দিয়ে নিশ্চিন্তে রঙ করা যায়।</p>',
 '<p><strong>RONGKORI</strong> is a Bangladeshi creative publishing brand dedicated exclusively to physical printed coloring books. Our mission is to spark screen-free imagination through thoughtful illustrations and tactile paper quality.</p><p>Every book is printed on thick, bleed-resistant paper suitable for crayons, colored pencils, and markers.</p>',
 1),
('contact-us', 'যোগাযোগ করুন', 'Contact Us',
 '<p>অর্ডার, কাস্টম গিফট বক্স অথবা যেকোনো তথ্যের জন্য আমাদের সাথে যোগাযোগ করুন।</p><ul><li>ফোন / হোয়াটসঅ্যাপ: +880 1700-000000</li><li>ইমেইল: hello@rongkori.com</li><li>ঠিকানা: ধানমন্ডি, ঢাকা-১২০৫, বাংলাদেশ</li></ul>',
 '<p>Reach out to us for order assistance, school bulk inquiries, or general questions.</p><ul><li>Phone / WhatsApp: +880 1700-000000</li><li>Email: hello@rongkori.com</li><li>Address: Dhanmondi, Dhaka-1205, Bangladesh</li></ul>',
 1),
('faq', 'সচরাচর জিজ্ঞাসিত প্রশ্ন (FAQ)', 'Frequently Asked Questions',
 '<h4>১. আপনাদের বই কি ডিজিটাল পিডিএফ না প্রিন্টেড বই?</h4><p>রংকরি শুধুমাত্র প্রিন্টেড ফিজিক্যাল কালারিং বই বিক্রি করে, কোনো পিডিএফ বা ডিজিটাল ডাউনলোড বিক্রি করা হয় না।</p><h4>২. ডেলিভারি পেতে কতদিন লাগে?</h4><p>ঢাকার ভেতরে ১-২ কর্মদিবস এবং ঢাকার বাইরে ৩-৫ কর্মদিবসের মধ্যে ডেলিভারি দেওয়া হয়।</p><h4>৩. ক্যাশ অন ডেলিভারি (COD) কি আছে?</h4><p>হ্যাঁ, সারা বাংলাদেশে ক্যাশ অন ডেলিভারি সুবিধা রয়েছে। এছাড়াও বিকাশ, নগদ ও ব্যাংক ট্রান্সফারের মাধ্যমেও পেমেন্ট করা যায়।</p>',
 '<h4>1. Are these printed physical books or PDF downloads?</h4><p>RONGKORI sells only physical printed coloring books delivered across Bangladesh. We do not sell digital downloads or PDFs.</p><h4>2. How long does delivery take?</h4><p>Inside Dhaka delivery takes 1–2 business days, and outside Dhaka takes 3–5 business days.</p><h4>3. Is Cash on Delivery (COD) available?</h4><p>Yes, Cash on Delivery is available nationwide, alongside manual bKash, Nagad, and Bank Transfer.</p>',
 1),
('shipping-policy', 'শিপিং ও ডেলিভারি নীতিমালা', 'Shipping Policy',
 '<p>ঢাকার ভেতরে ডেলিভারি চার্জ ৬০ টাকা এবং ঢাকার বাইরে ১২০ টাকা। ১২০০ টাকার বেশি অর্ডারে সারা বাংলাদেশে ফ্রি ডেলিভারি। প্রিন্ট-অন-ডিমান্ড (POD) বই প্রিন্ট ও মান যাচাইয়ের জন্য অতিরিক্ত ১-২ দিন সময় লাগতে পারে।</p>',
 '<p>Standard shipping is ৳60 inside Dhaka and ৳120 outside Dhaka. Orders above ৳1,200 qualify for free shipping across Bangladesh. Print-on-Demand (POD) titles may require 1–2 extra days for printing and quality inspection.</p>',
 1),
('return-refund-policy', 'রিটার্ন ও রিফান্ড নীতিমালা', 'Return & Refund Policy',
 '<p>ভুল বই, ক্ষতিগ্রস্ত প্যাকেট বা প্রিন্টিং ত্রুটি থাকলে ডেলিভারি পাওয়ার ৪৮ ঘণ্টার মধ্যে ছবি সহ আমাদের জানান। যাচাই সাপেক্ষে বিনামূল্যে পরিবর্তন বা সম্পূর্ণ রিফান্ড প্রদান করা হবে।</p>',
 '<p>If you receive a damaged book, printing defect, or incorrect item, contact us with photos within 48 hours of delivery for a free replacement or full refund.</p>',
 1),
('privacy-policy', 'গোপনীয়তা নীতি (Privacy Policy)', 'Privacy Policy',
 '<p>গ্রাহকের নাম, মোবাইল নম্বর ও ডেলিভারি ঠিকানা শুধুমাত্র অর্ডার প্রক্রিয়াকরণ ও কুরিয়ার ডেলিভারির কাজে ব্যবহৃত হয়। আমরা কোনো তৃতীয় পক্ষের কাছে গ্রাহকের ব্যক্তিগত তথ্য বিক্রি বা শেয়ার করি না।</p>',
 '<p>Customer names, phone numbers, and delivery addresses are used strictly to process orders and coordinate courier delivery. We never sell or share customer data with third parties.</p>',
 1),
('terms-and-conditions', 'শর্তাবলী', 'Terms & Conditions',
 '<p>রংকরি ওয়েবসাইট থেকে অর্ডার করার মাধ্যমে আপনি আমাদের মূল্য, ডেলিভারি সময়সীমা ও রিটার্ন নীতিমালায় সম্মতি প্রদান করছেন। পণ্যের মূল্য ও স্টক যেকোনো সময় হালনাগাদ হতে পারে।</p>',
 '<p>By placing an order on RONGKORI, you agree to our pricing, delivery timelines, and return policy. Product availability and pricing are verified server-side at checkout.</p>',
 1)
ON DUPLICATE KEY UPDATE `title_bn` = VALUES(`title_bn`), `title_en` = VALUES(`title_en`);
