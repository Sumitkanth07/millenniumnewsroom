<?php

namespace Database\Seeders;

use App\Models\Author;
use App\Models\Blog;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class EditorialPortalSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('is_admin', true)->first() ?? User::first();
        if (! $admin) {
            return;
        }

        $deskAuthor = Author::firstOrCreate(
            ['slug' => 'editorial-desk'],
            [
                'name' => 'Editorial Desk',
                'designation' => 'News Desk',
                'bio' => 'MILLENNIUM NEWSROOM reporting, analysis and explainer desk.',
                'is_active' => true,
            ]
        );

        // Ensure missing requested top-level sections exist without duplicating existing categories
        $extraCategories = [
            [
                'slug' => 'india',
                'name' => 'India',
                'description' => 'National infrastructure, public systems, federalism, urban transit and regional development coverage across India.',
                'meta_title' => 'India News & Infrastructure Explainers | MILLENNIUM NEWSROOM',
                'meta_description' => 'National public affairs, digital infrastructure, transit corridors and economic transition reporting across India.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'world',
                'name' => 'World',
                'description' => 'Global trade corridors, maritime logistics, supply chains, international finance and geopolitical briefings.',
                'meta_title' => 'World News & Global Trade Briefings | MILLENNIUM NEWSROOM',
                'meta_description' => 'International trade, supply chain resilience, cross-border systems and global economic affairs from MILLENNIUM NEWSROOM.',
                'sort_order' => 4,
            ],
            [
                'slug' => 'science-and-innovation',
                'name' => 'Science & Innovation',
                'description' => 'Applied research, energy storage materials, genomics, Earth observation and industrial science explainers.',
                'meta_title' => 'Science & Innovation Reporting | MILLENNIUM NEWSROOM',
                'meta_description' => 'Deep explainers on battery chemistry, satellite Earth observation, precision medicine and sustainable materials.',
                'sort_order' => 11,
            ],
            [
                'slug' => 'environment-and-sustainability',
                'name' => 'Environment & Sustainability',
                'description' => 'Decarbonization pathways, urban climate adaptation, circular water management and clean grid systems.',
                'meta_title' => 'Environment & Sustainability | MILLENNIUM NEWSROOM',
                'meta_description' => 'Editorial explainers on clean power integration, industrial decarbonization, urban resilience and climate finance.',
                'sort_order' => 12,
            ],
        ];

        foreach ($extraCategories as $catDef) {
            Category::firstOrCreate(
                ['slug' => $catDef['slug']],
                [
                    'name' => $catDef['name'],
                    'description' => $catDef['description'],
                    'meta_title' => $catDef['meta_title'],
                    'meta_description' => $catDef['meta_description'],
                    'sort_order' => $catDef['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $categoriesBySlug = Category::all()->keyBy('slug');

        // Use verified on-disk editorial images (preferring newly generated editorial covers where copied)
        $pickImage = function (array $candidates): string {
            foreach ($candidates as $rel) {
                if (is_file(public_path($rel))) {
                    return $rel;
                }
            }

            return 'uploads/1781634429_6a31957d44115_Millennium_Newsroom.png';
        };

        $articles = [
            // BUSINESS (adding 1 to complement existing 5 -> 6 total)
            [
                'category' => 'business',
                'title' => 'Explainer: How Supply Chain Regionalization Shapes Industrial Capital Planning',
                'slug' => 'explainer-supply-chain-regionalization-industrial-capital-planning',
                'image' => $pickImage(['uploads/2026/09/business_growth_test.jpg', 'uploads/editorial/markets_finance.jpg']),
                'alt' => 'Industrial logistics hub and corporate capital allocation briefing',
                'excerpt' => 'An evergreen editorial explainer on why manufacturers balance cost efficiency with multi-node sourcing and inventory buffers.',
                'body' => $this->essayBody(
                    'Over recent decades, global manufacturing optimized predominantly for lowest unit cost and single-source specialization. Disruption across maritime corridors and single-region bottlenecks has steadily shifted boardroom priorities toward resilience and regional redundancy.',
                    'Multi-Node Sourcing and Lead-Time Risk',
                    'Instead of relying exclusively on distant tier-one suppliers, industrial firms increasingly evaluate total landed cost alongside transit predictability, tariff exposure, and working capital requirements. Holding duplicate tooling across two regions raises upfront capital expenditure, yet lowers revenue interruption risk when port congestion or customs delays occur.',
                    'Supplier Ecosystem Depth',
                    'Relocating final assembly is rarely effective unless component sub-suppliers, testing laboratories, and cold-chain or freight forwarders co-locate nearby. Corporate planners therefore audit logistics infrastructure, grid reliability, and skilled technical labor depth before committing multi-year factory budgets.'
                ),
                'featured' => true,
                'hours_ago' => 2,
            ],

            // MARKETS (adding 3 explainers)
            [
                'category' => 'markets',
                'title' => 'Explainer: Why Bond Yield Curves Signal Expectations Beyond Short-Term Rates',
                'slug' => 'explainer-why-bond-yield-curves-signal-macro-expectations',
                'image' => $pickImage(['uploads/editorial/markets_finance.jpg', 'uploads/2026/09/banking_digital_test.jpg']),
                'alt' => 'Financial district glass atrium overlooking market skyline',
                'excerpt' => 'Understanding sovereign yield curve shapes, term premiums, and how fixed-income desks interpret long-dated borrowing costs.',
                'body' => $this->essayBody(
                    'While central bank policy decisions capture immediate headlines, institutional portfolio managers track the entire maturity spectrum of sovereign bonds to gauge inflation expectations and long-run growth confidence.',
                    'What Term Structure Measures',
                    'A yield curve plots interest rates across maturities ranging from short-term treasury bills to multi-decade government bonds. In normal expansionary conditions, longer maturities offer higher yields to compensate investors for locking up capital over extended time horizons and facing greater duration sensitivity.',
                    'Interpreting Flattening and Steepening',
                    'Shifts between short-end and long-end yields reflect how fixed-income markets reprice future policy paths, fiscal issuance volume, and credit demand. Analysts pair yield spreads with real inflation-indexed yields before drawing conclusions about corporate borrowing conditions.'
                ),
                'featured' => true,
                'trending' => true,
                'hours_ago' => 4,
            ],
            [
                'category' => 'markets',
                'title' => 'Editorial Guide: Market Liquidity, Bid-Ask Spreads, and Order Execution Quality',
                'slug' => 'editorial-guide-market-liquidity-bid-ask-spreads-execution',
                'image' => $pickImage(['uploads/editorial/markets_finance.jpg', 'uploads/2026/09/corporate_earnings_test.jpg']),
                'alt' => 'Modern financial market architecture at dawn',
                'excerpt' => 'How order book depth, market-maker inventory, and volatility affect transaction costs across equities and fixed income.',
                'body' => $this->essayBody(
                    'Headline index levels show where the last trade occurred, yet actual transaction costs for institutional and retail participants depend heavily on underlying order book depth and market liquidity.',
                    'Depth Beyond Top-of-Book Quotes',
                    'A narrow bid-ask spread for small lot sizes can widen quickly when larger institutional blocks enter an exchange during thin trading sessions. Portfolio desks therefore examine cumulative volume resting across multiple price levels before staging execution.',
                    'Circuit Breakers and Volatility Controls',
                    'Modern exchanges deploy automated volatility auctions and dynamic price bands to pause disorderly order imbalances briefly, allowing liquidity providers to refresh quotes and preventing flash pricing distortions across correlated instruments.'
                ),
                'hours_ago' => 14,
            ],
            [
                'category' => 'markets',
                'title' => 'Explainer: Passive Index Rebalancing and Institutional Flow Dynamics',
                'slug' => 'explainer-passive-index-rebalancing-institutional-flows',
                'image' => $pickImage(['uploads/2026/09/corporate_earnings_test.jpg', 'uploads/editorial/markets_finance.jpg']),
                'alt' => 'Institutional equity markets analysis briefing',
                'excerpt' => 'Why scheduled benchmark reconstitutions concentrate closing-auction volume and shape free-float weightings.',
                'body' => $this->essayBody(
                    'As index-tracking funds and exchange-traded products manage a substantial share of public equity assets, scheduled benchmark reviews have become key liquidity events on global trading calendars.',
                    'Free-Float Methodology and Inclusion Criteria',
                    'Major index compilers adjust constituent weights according to investable free float, minimum liquidity screens, and sector balance rules rather than gross market capitalization alone. Changes to closely held promoter stakes can therefore alter index weightings independently of price moves.',
                    'Closing Auction Concentration',
                    'To minimize tracking error against official closing benchmarks, index managers route a significant share of rebalancing orders into the closing auction, where multilateral matching concentrates liquidity and establishes single settlement prices.'
                ),
                'hours_ago' => 26,
            ],

            // TECHNOLOGY (adding 3 explainers -> 5 total)
            [
                'category' => 'technology',
                'title' => 'Explainer: Why Inference Economics Now Drive Enterprise Cloud Architecture',
                'slug' => 'explainer-inference-economics-enterprise-cloud-architecture',
                'image' => $pickImage(['uploads/editorial/technology_infra.jpg', 'uploads/1781634429_6a31957d44115_Millennium_Newsroom.png']),
                'alt' => 'Data center server corridors and optical fiber infrastructure',
                'excerpt' => 'As organizations move software assistants into daily production, recurring inference latency and memory bandwidth outweigh training costs.',
                'body' => $this->essayBody(
                    'Initial enterprise enthusiasm around modern AI systems centered on model training clusters. Once organizations transition tools from pilot sandboxes into everyday customer and employee workflows, recurring inference compute dominates total technology budgets.',
                    'Model Routing and Quantization',
                    'Engineering teams rarely need frontier-scale reasoning models for classification, extraction, or routing queries. Cascading architectures direct routine workloads to compact, quantized models while reserving heavy compute strictly for multi-step synthesis.',
                    'Memory Bandwidth and Caching',
                    'Because token generation is frequently constrained by high-bandwidth memory throughput rather than raw arithmetic alone, platform architects use prompt caching, semantic retrieval caches, and batched scheduling to maintain predictable response latency under peak load.'
                ),
                'featured' => true,
                'breaking' => true,
                'hours_ago' => 3,
            ],
            [
                'category' => 'technology',
                'title' => 'Explainer: Zero-Trust Identity Verification in Distributed Hybrid Workforces',
                'slug' => 'explainer-zero-trust-identity-verification-hybrid-workforces',
                'image' => $pickImage(['uploads/editorial/technology_infra.jpg', 'uploads/2026/09/banking_digital_test.jpg']),
                'alt' => 'Enterprise cybersecurity and network infrastructure illustration',
                'excerpt' => 'How cryptographic hardware keys, device posture checks, and micro-segmented access replace legacy perimeter VPNs.',
                'body' => $this->essayBody(
                    'Traditional corporate networks assumed everything inside an office firewall could be trusted once authenticated at login. Cloud SaaS tools and distributed engineering teams dissolved that perimeter permanently.',
                    'Continuous Authorization Over Implicit Trust',
                    'Under zero-trust architecture, every application request verifies user identity, phishing-resistant hardware token presence, and device security posture independently, regardless of whether the employee sits in headquarters or on mobile broadband.',
                    'Least-Privilege Service Segmentation',
                    'Isolating internal microservices limits lateral movement if any single endpoint credential is compromised, pairing identity governance with automated anomaly auditing and short-lived access certificates.'
                ),
                'hours_ago' => 18,
            ],
            [
                'category' => 'technology',
                'title' => 'Editorial Guide: Open Standards vs Proprietary Ecosystems in Digital Infrastructure',
                'slug' => 'editorial-guide-open-standards-vs-proprietary-digital-infrastructure',
                'image' => $pickImage(['uploads/editorial/technology_infra.jpg', 'uploads/2026/09/business_growth_test.jpg']),
                'alt' => 'Digital connectivity architecture and interoperability framework',
                'excerpt' => 'Why protocol interoperability lowers switching costs for public platforms and enterprise software buyers alike.',
                'body' => $this->essayBody(
                    'Technology buyers repeatedly weigh turnkey integration inside single-vendor suites against long-term portability offered by open technical specifications and standard APIs.',
                    'Vendor Lock-In and Data Gravity',
                    'Even when licensing fees begin competitively, proprietary data schemas and undocumented workflows create steep migration friction later. Open wire protocols and portable container standards let institutions change cloud or tooling providers without rewriting core business logic.',
                    'Ecosystem Governance Trade-offs',
                    'Successful open protocols pair neutral standards bodies with clear conformance testing so competing implementations stay genuinely interoperable across independent vendors.'
                ),
                'hours_ago' => 32,
            ],

            // CXO VIEW (adding 4 published articles -> 4 published + existing 1 draft)
            [
                'category' => 'cxo-view',
                'title' => 'CXO View: Structuring Capital Allocation Between Core Operations and New Bets',
                'slug' => 'cxo-view-capital-allocation-core-operations-new-bets',
                'image' => $pickImage(['uploads/editorial/cxo_leadership.jpg', 'uploads/2026/09/corporate_earnings_test.jpg']),
                'alt' => 'Minimalist boardroom overlooking financial district',
                'excerpt' => 'How chief executives and CFOs set stage-gate milestones so exploratory initiatives earn expansion capital responsibly.',
                'body' => $this->essayBody(
                    'Capital discipline separates durable market leaders from organizations that dilute returns during expansion cycles. Chief executives face steady tension between defending core margin engines and funding unproven adjacencies.',
                    'Stage-Gate Funding Discipline',
                    'Rather than approving multi-year budgets upfront for speculative divisions, experienced leadership teams release tranches tied to operational proof points—such as customer retention, gross unit margin, or compliance readiness.',
                    'Preventing Legacy Overhead Creep',
                    'New business units thrive when shielded from excessive centralized reporting while remaining accountable to clear return-on-invested-capital hurdles reviewed quarterly by executive committees.'
                ),
                'featured' => true,
                'hours_ago' => 5,
            ],
            [
                'category' => 'cxo-view',
                'title' => 'CXO View: Building Board-Level Cybersecurity and Operational Continuity Readiness',
                'slug' => 'cxo-view-board-level-cybersecurity-continuity-readiness',
                'image' => $pickImage(['uploads/editorial/cxo_leadership.jpg', 'uploads/editorial/technology_infra.jpg']),
                'alt' => 'Executive governance room and corporate continuity planning',
                'excerpt' => 'Why executive leadership treats incident drills, immutable backups, and vendor accountability as core governance duties.',
                'body' => $this->essayBody(
                    'Cyber resilience is no longer confined to IT ticket queues. Prolonged system downtime directly interrupts revenue recognition, supplier settlement, customer trust, and regulatory disclosure obligations.',
                    'Tabletop Exercises Across Functions',
                    'Effective continuity planning tests legal, communications, finance, and operations leadership together under realistic disruption scenarios before real incidents test response times.',
                    'Third-Party Concentration Oversight',
                    'Auditing critical SaaS, cloud hosting, and payment gateway dependencies ensures single-vendor outages have documented fallback operating procedures.'
                ),
                'hours_ago' => 20,
            ],
            [
                'category' => 'cxo-view',
                'title' => 'CXO View: Designing Cross-Functional Product Teams That Stay Close to Customers',
                'slug' => 'cxo-view-cross-functional-product-teams-close-to-customers',
                'image' => $pickImage(['uploads/editorial/cxo_leadership.jpg', 'uploads/2026/09/business_growth_test.jpg']),
                'alt' => 'Corporate leadership and operational strategy workspace',
                'excerpt' => 'Practical leadership habits that shorten feedback loops between frontline customer insights and engineering roadmaps.',
                'body' => $this->essayBody(
                    'As enterprises scale past early founder oversight, handoffs between sales, support, product management, and engineering frequently slow execution and dilute accountability.',
                    'Outcome Ownership Over Activity Metrics',
                    'High-performing leadership teams align product squads around measurable customer outcomes—activation reliability, support ticket reduction, or renewal quality—rather than isolated feature shipping volume.',
                    'Direct Field Exposure',
                    'Structured monthly reviews of unedited customer workflows keep senior product decision-makers anchored in practical buyer friction rather than internal presentation decks.'
                ),
                'hours_ago' => 36,
            ],
            [
                'category' => 'cxo-view',
                'title' => 'CXO View: Aligning Workforce Upskilling With Rapid Workflow Automation',
                'slug' => 'cxo-view-workforce-upskilling-workflow-automation',
                'image' => $pickImage(['uploads/editorial/cxo_leadership.jpg', 'uploads/1781634429_6a31957d44115_Millennium_Newsroom.png']),
                'alt' => 'Executive conference table representing workforce transformation',
                'excerpt' => 'How CHROs and COOs retrain mid-career domain specialists alongside new digital workflow tools.',
                'body' => $this->essayBody(
                    'Software automation changes the task mix inside existing roles long before it replaces entire departments. Organizations that pair tool rollouts with domain-specific training capture productivity gains far faster.',
                    'Investing in Domain Context',
                    'Employees who already understand compliance nuances, vendor relationships, and quality standards are often best positioned to supervise automated workflows once trained on validation and exception handling.',
                    'Clear Internal Mobility Pathways',
                    'Publishing transparent role progressions and project fellowships helps retain institutional knowledge while modernizing core back-office operations.'
                ),
                'hours_ago' => 50,
            ],

            // STARTUP-STORIES (adding 4 published -> 4 published + existing 1 draft)
            [
                'category' => 'startup-stories',
                'title' => 'Founder Playbook: Validating B2B Problem Urgency Before Scaling Headcount',
                'slug' => 'founder-playbook-validating-b2b-problem-urgency',
                'image' => $pickImage(['uploads/editorial/startup_studio.jpg', 'uploads/2026/09/business_growth_test.jpg']),
                'alt' => 'Modern sunlit startup studio workspace',
                'excerpt' => 'Why early-stage enterprise founders focus on paid design partnerships and workflow pain rather than premature sales expansion.',
                'body' => $this->essayBody(
                    'One of the costliest mistakes in B2B software is hiring an outbound sales team before product usage shows genuine urgency. Complimentary pilot enthusiasm rarely guarantees budget approval when procurement cycles tighten.',
                    'Paid Validation Over Free Pilots',
                    'Securing even modest paid commitments from initial design partners tests whether a problem sits high enough on the buyer priority list to justify security reviews, onboarding time, and annual budget line items.',
                    'Measuring Repeat Workflow Dependency',
                    'Observing which spreadsheets or manual processes a customer retires after adopting a startup tool offers clearer signal than survey scores alone.'
                ),
                'featured' => true,
                'hours_ago' => 7,
            ],
            [
                'category' => 'startup-stories',
                'title' => 'Explainer: Understanding Gross Margin Discipline in Asset-Light vs Deep-Tech Startups',
                'slug' => 'explainer-gross-margin-discipline-asset-light-deep-tech',
                'image' => $pickImage(['uploads/2026/09/business_growth_test.jpg', 'uploads/editorial/startup_studio.jpg']),
                'alt' => 'Startup finance and unit economics briefing',
                'excerpt' => 'Why investors evaluate software, marketplace, and hardware startups through distinct margin and payback lenses.',
                'body' => $this->essayBody(
                    'Unit economics conversations often apply uniform software benchmarks across fundamentally different business models, creating confusion around healthy operating profiles.',
                    'Separating Variable Delivery Costs',
                    'Honest gross margin accounting includes hosting, payment processing, customer onboarding support, warranty reserves, and logistics overhead tied directly to fulfilling each order or subscription.',
                    'Capital Payback and Working Capital',
                    'Hardware and climate-tech ventures carry higher early R&D and inventory needs, yet strong intellectual property and multi-year supply agreements can yield resilient long-term cash flows when milestone financing is structured properly.'
                ),
                'hours_ago' => 22,
            ],
            [
                'category' => 'startup-stories',
                'title' => 'Editorial Guide: How Founders Prepare Clean Data Rooms Ahead of Institutional Rounds',
                'slug' => 'editorial-guide-founders-clean-data-rooms-institutional-rounds',
                'image' => $pickImage(['uploads/2026/09/corporate_earnings_test.jpg', 'uploads/2026/09/business_growth_test.jpg']),
                'alt' => 'Startup corporate diligence and governance overview',
                'excerpt' => 'Standardized cohort metrics, cap table clarity, and IP assignments shorten diligence friction during fundraising.',
                'body' => $this->essayBody(
                    'Fundraising slowdowns frequently stem less from macro hesitation than from disorganized operational reporting discovered during formal diligence.',
                    'Cohort Retention and Revenue Quality',
                    'Clear monthly cohort tables separating expansion revenue, churn, and net dollar retention let prospective investors verify underlying demand without reconciling conflicting spreadsheets.',
                    'Governance and IP Hygiene',
                    'Ensuring founder vesting schedules, contractor intellectual property assignments, and statutory filings stay current before pitching avoids last-minute closing delays.'
                ),
                'hours_ago' => 40,
            ],
            [
                'category' => 'startup-stories',
                'title' => 'Explainer: Distribution Moats Beyond Paid Digital Customer Acquisition',
                'slug' => 'explainer-distribution-moats-beyond-paid-digital-acquisition',
                'image' => $pickImage(['uploads/editorial/startup_studio.jpg', 'uploads/2026/09/banking_digital_test.jpg']),
                'alt' => 'Founder growth strategy and partnership channels',
                'excerpt' => 'When ad auction costs rise, durable startups build channel partnerships, embedded workflows, and organic trust.',
                'body' => $this->essayBody(
                    'Relying solely on paid search and social auctions leaves young companies vulnerable to rising click costs and platform algorithm changes.',
                    'Embedded Ecosystem Partnerships',
                    'Integrating directly into existing accounting, ERP, or logistics systems places new products where commercial buyers already work every day.',
                    'Documentation and Educational Credibility',
                    'Publishing clear technical guides, transparent pricing calculators, and verifiable case documentation earns compounding organic discovery with lower marginal acquisition cost.'
                ),
                'hours_ago' => 56,
            ],

            // HEALTHCARE (adding 3 explainers -> 4 total)
            [
                'category' => 'healthcare',
                'title' => 'Explainer: Interoperable Electronic Health Records and Patient Care Continuity',
                'slug' => 'explainer-interoperable-electronic-health-records-care-continuity',
                'image' => $pickImage(['uploads/editorial/healthcare_research.jpg', 'uploads/2026/09/healthcare_advances_test.jpg']),
                'alt' => 'Contemporary hospital research atrium and diagnostic center',
                'excerpt' => 'How standardized clinical data formats reduce duplicate diagnostic tests and improve specialist referrals.',
                'body' => $this->essayBody(
                    'Patients navigating multiple clinics and hospitals often carry paper folders or repeat identical blood panels because disconnected software systems cannot exchange diagnostic records smoothly.',
                    'Structured Exchange Standards',
                    'Modern interoperability standards organize allergies, medication histories, lab results, and discharge summaries into structured fields rather than locked scanned PDFs, enabling rapid clinical review during emergencies.',
                    'Patient Consent and Privacy Safeguards',
                    'Consent-driven digital architectures let patients approve temporary record sharing between primary physicians and specialists while maintaining strict audit trails and role-based access.'
                ),
                'trending' => true,
                'hours_ago' => 6,
            ],
            [
                'category' => 'healthcare',
                'title' => 'Editorial Guide: Scaling Telemedicine Beyond Video Consultations Into Diagnostics',
                'slug' => 'editorial-guide-scaling-telemedicine-into-diagnostics',
                'image' => $pickImage(['uploads/2026/09/healthcare_advances_test.jpg', 'uploads/editorial/healthcare_research.jpg']),
                'alt' => 'Telemedicine and preventive clinical diagnostics guide',
                'excerpt' => 'Connecting spoke clinics, point-of-care diagnostics, and specialist hubs bridges geographic care gaps.',
                'body' => $this->essayBody(
                    'Video consultations expanded remote doctor access significantly, yet primary care frequently depends on timely physical vitals, imaging, and pathology follow-through.',
                    'Hub-and-Spoke Assisted Care',
                    'Trained community health technicians stationed at neighborhood clinics capture standardized vitals, ECG strips, and sample draws while connecting patients seamlessly to remote specialists.',
                    'Clear Triage Boundaries',
                    'Responsible telehealth protocols clearly separate chronic follow-up care and prescription reviews from acute emergency conditions requiring immediate in-person intervention.'
                ),
                'hours_ago' => 24,
            ],
            [
                'category' => 'healthcare',
                'title' => 'Explainer: Cold-Chain Logistics Reliability in Biologics and Vaccine Distribution',
                'slug' => 'explainer-cold-chain-logistics-biologics-vaccine-distribution',
                'image' => $pickImage(['uploads/editorial/healthcare_research.jpg', 'uploads/2026/09/healthcare_advances_test.jpg']),
                'alt' => 'Clinical biopharma storage and healthcare supply systems',
                'excerpt' => 'Temperature-controlled warehousing and continuous telemetry protect sensitive biologics from manufacturing plant to clinic.',
                'body' => $this->essayBody(
                    'As modern medicine shifts increasingly toward biologics, monoclonal therapies, and mRNA formulations, supply-chain temperature stability directly determines clinical potency.',
                    'Continuous Thermal Telemetry',
                    'Connected data loggers inside insulated transit containers track temperature excursions across airport tarmacs and rural last-mile routes, alerting quality assurance teams before compromised doses reach clinics.',
                    'Regional Buffer Storage',
                    'Solar-backed refrigeration units and regional depot networks minimize spoilage risk across areas facing intermittent grid power.'
                ),
                'hours_ago' => 42,
            ],

            // SPORTS (adding 3 explainers -> 4 total)
            [
                'category' => 'sports',
                'title' => 'Explainer: How Biomechanics and Workload Telemetry Prevent Athlete Overuse Injuries',
                'slug' => 'explainer-biomechanics-workload-telemetry-prevent-injuries',
                'image' => $pickImage(['uploads/editorial/sports_stadium.jpg', 'uploads/2026/09/sports_championship_test.jpg']),
                'alt' => 'Olympic-standard athletics track inside modern stadium',
                'excerpt' => 'Modern high-performance teams pair GPS load monitoring and recovery science with coaching intuition across long seasons.',
                'body' => $this->essayBody(
                    'Dense tournament calendars test athlete durability across cricket, football, tennis, and Olympic track disciplines alike. Sports science departments increasingly prioritize load management before minor fatigue cascades into soft-tissue injury.',
                    'Balancing Acute and Chronic Training Loads',
                    'Coaches monitor sudden spikes in sprint volume, bowling workloads, or high-intensity decelerations relative to an athlete’s multi-week conditioning baseline.',
                    'Recovery as Competitive Advantage',
                    'Structured sleep hygiene, travel recovery protocols across time zones, and targeted strength screening sustain late-season performance more reliably than extra conditioning drills.'
                ),
                'trending' => true,
                'hours_ago' => 8,
            ],
            [
                'category' => 'sports',
                'title' => 'Editorial Guide: Grassroots Academy Infrastructure and Talent Identification Pipelines',
                'slug' => 'editorial-guide-grassroots-academy-talent-pipelines',
                'image' => $pickImage(['uploads/2026/09/sports_championship_test.jpg', 'uploads/editorial/sports_stadium.jpg']),
                'alt' => 'Stadium track and youth athletics development facility',
                'excerpt' => 'Why multi-sport community facilities, certified coaching education, and age-group leagues widen national podium pipelines.',
                'body' => $this->essayBody(
                    'Consistent international competitiveness rarely springs from isolated star athletes; it grows out of accessible community pitches, standardized youth coaching, and structured regional leagues.',
                    'Education Alongside Competition',
                    'Leading residential academies integrate accredited schooling and sports nutrition with progressive skill development so young athletes do not face binary trade-offs early in adolescence.',
                    'Coach Certification Standards',
                    'Training grassroots physical education instructors in movement fundamentals prevents early burnout and broadens participation across district-level schools.'
                ),
                'hours_ago' => 28,
            ],
            [
                'category' => 'sports',
                'title' => 'Explainer: Broadcast Technology, Officiating Review Systems, and Fan Engagement',
                'slug' => 'explainer-broadcast-technology-officiating-review-systems',
                'image' => $pickImage(['uploads/editorial/sports_stadium.jpg', 'uploads/2026/09/sports_championship_test.jpg']),
                'alt' => 'Modern stadium architecture and sports broadcast technology',
                'excerpt' => 'High-frame-rate optical tracking and transparent decision protocols balance accuracy with match flow.',
                'body' => $this->essayBody(
                    'Multi-camera tracking systems have transformed both live sports broadcasting and split-second officiating reviews in boundary, offside, and ball-trajectory decisions.',
                    'Synchronized Frame Capture and Calibration',
                    'Calibrating optical cameras around stadium perimeters allows automated three-dimensional reconstruction within seconds, minimizing prolonged stoppage delays.',
                    'Clear Communication to Spectators',
                    'Displaying clear visual replays and brief referee explanations on stadium screens and streams maintains supporter trust during tight matches.'
                ),
                'hours_ago' => 48,
            ],

            // COMPANIES (adding 3 explainers -> 4 total)
            [
                'category' => 'companies',
                'title' => 'Explainer: Corporate Demergers and Why Conglomerates Unlock Pure-Play Focus',
                'slug' => 'explainer-corporate-demergers-conglomerates-pure-play-focus',
                'image' => $pickImage(['uploads/2026/09/corporate_earnings_test.jpg', 'uploads/editorial/cxo_leadership.jpg']),
                'alt' => 'Corporate restructuring and capital markets explainer',
                'excerpt' => 'When distinct business verticals carry different capital needs and growth profiles, standalone listings sharpen accountability.',
                'body' => $this->essayBody(
                    'Diversified industrial groups often build multiple unrelated businesses under one holding umbrella, only to discover public equity markets discount mixed conglomerates relative to focused peers.',
                    'Tailored Capital Structures',
                    'A mature cash-generative utility division and a capital-intensive digital venture rarely fit identical dividend policies or leverage ratios. Spinning off independent units lets each management team match capital allocation to its own lifecycle.',
                    'Cleaner Executive Incentives',
                    'Dedicated boards and share-based incentives tied directly to segment performance clarify investor reporting and operational governance.'
                ),
                'hours_ago' => 10,
            ],
            [
                'category' => 'companies',
                'title' => 'Editorial Guide: Post-Merger Integration and Why Cultural Alignment Matters Most',
                'slug' => 'editorial-guide-post-merger-integration-cultural-alignment',
                'image' => $pickImage(['uploads/editorial/cxo_leadership.jpg', 'uploads/2026/09/corporate_earnings_test.jpg']),
                'alt' => 'Corporate strategy conference setting',
                'excerpt' => 'Deal models succeed on spreadsheets, but actual synergy capture hinges on IT unification, customer retention, and leadership clarity.',
                'body' => $this->essayBody(
                    'Corporate acquisitions generate maximum attention on announcement day, yet long-term value creation takes place during the first twelve months of operational integration.',
                    'Protecting Customer Continuity First',
                    'When sales territories, billing portals, and support contacts shift simultaneously, competitors seize the opportunity to court unsettled clients. Keeping customer-facing service stable takes priority before internal ERP consolidation.',
                    'Transparent Decision Governance',
                    'Establishing clear leadership roles early prevents middle-management paralysis and retains key technical talent across both merging organizations.'
                ),
                'hours_ago' => 30,
            ],
            [
                'category' => 'companies',
                'title' => 'Explainer: Working Capital Discipline in Manufacturing and Retail Supply Chains',
                'slug' => 'explainer-working-capital-discipline-manufacturing-retail',
                'image' => $pickImage(['uploads/2026/09/business_growth_test.jpg', 'uploads/2026/09/corporate_earnings_test.jpg']),
                'alt' => 'Industrial corporate working capital briefing',
                'excerpt' => 'Managing receivables, supplier terms, and inventory turnover improves free cash flow without raising debt.',
                'body' => $this->essayBody(
                    'Revenue growth alone can strain corporate liquidity if inventory piles up in regional warehouses or receivables stretch beyond standard credit windows.',
                    'Cash Conversion Cycle Fundamentals',
                    'Finance leaders monitor days inventory outstanding, days sales outstanding, and payable terms together to understand how long cash remains tied inside operations between raw input purchase and final customer collection.',
                    'Demand Forecasting Integration',
                    'Sharing real-time point-of-sale sell-through data upstream with contract manufacturers trims excess safety stock and reduces markdown risk.'
                ),
                'hours_ago' => 52,
            ],

            // POLITICS & GOVERNANCE (adding 3 explainers -> 4 total)
            [
                'category' => 'politics',
                'title' => 'Explainer: How Public Procurement Transparency Improves Infrastructure Delivery',
                'slug' => 'explainer-public-procurement-transparency-infrastructure-delivery',
                'image' => $pickImage(['uploads/editorial/politics_governance.jpg', 'uploads/editorial/india_infrastructure.jpg']),
                'alt' => 'Classical civic columns and public governance architecture',
                'excerpt' => 'Electronic tendering, milestone-based payments, and independent quality audits curb project delays and cost overruns.',
                'body' => $this->essayBody(
                    'Public capital expenditure spans highways, water networks, municipal transit, and digital systems. How contracts are structured and monitored often matters as much as total budgetary outlays.',
                    'Competitive Digital Tendering',
                    'Open e-procurement portals standardize bid documentation, preserve verifiable audit trails, and broaden contractor participation beyond narrow local networks.',
                    'Independent Engineering Verification',
                    'Linking contractor disbursements to certified physical progress milestones rather than simple calendar dates strengthens delivery incentives and public accountability.'
                ),
                'hours_ago' => 12,
            ],
            [
                'category' => 'politics',
                'title' => 'Editorial Guide: Municipal Finance Reform and Urban Service Delivery Capacity',
                'slug' => 'editorial-guide-municipal-finance-reform-urban-service-delivery',
                'image' => $pickImage(['uploads/editorial/politics_governance.jpg', 'uploads/editorial/lifestyle_urban.jpg']),
                'alt' => 'Civic institution building in morning light',
                'excerpt' => 'Reliable property tax mapping, creditworthy civic accounting, and local revenue streams underpin resilient city services.',
                'body' => $this->essayBody(
                    'Rapid urbanization places growing strain on city drainage, public transit, solid waste processing, and primary clinics, yet local municipal bodies often rely heavily on unpredictable intergovernmental transfers.',
                    'Accrual Accounting and Asset Registers',
                    'Standardized municipal balance sheets and GIS-mapped property registries help local authorities improve collection efficiency and plan multi-year civic capital budgets transparently.',
                    'Citizen Feedback Loops',
                    'Public dashboards tracking streetlighting repairs, water uptime, and tender schedules strengthen civic trust in municipal governance.'
                ),
                'hours_ago' => 34,
            ],
            [
                'category' => 'politics',
                'title' => 'Explainer: Regulatory Impact Assessments in Modern Economic Policy Design',
                'slug' => 'explainer-regulatory-impact-assessments-economic-policy',
                'image' => $pickImage(['uploads/editorial/politics_governance.jpg', 'uploads/2026/09/opinion_policy_test.jpg']),
                'alt' => 'Public policy drafting and institutional governance view',
                'excerpt' => 'Structured public consultation and compliance cost evaluation help regulators prevent unintended friction for smaller firms.',
                'body' => $this->essayBody(
                    'Well-intentioned rules frequently carry asymmetric compliance burdens: large corporations absorb dedicated legal teams easily, while smaller enterprises struggle with overlapping filing portals.',
                    'Proportionality and Consultation Windows',
                    'Publishing draft rules with clear problem statements and allowing structured stakeholder comment windows surfaces practical implementation flaws before rules take legal effect.',
                    'Periodic Sunset Reviews',
                    'Evaluating whether older reporting mandates remain necessary alongside newer digital filings reduces cumulative compliance drag across productive sectors.'
                ),
                'hours_ago' => 58,
            ],

            // OPINION (adding 2 editorial essays -> 4 total)
            [
                'category' => 'opinion',
                'title' => 'Opinion: Why Long-Form Verification Still Matters in an Era of Instant Feeds',
                'slug' => 'opinion-why-long-form-verification-matters-instant-feeds',
                'image' => $pickImage(['uploads/2026/09/opinion_policy_test.jpg', 'uploads/1781634429_6a31957d44115_Millennium_Newsroom.png']),
                'alt' => 'Editorial commentary on journalism verification standards',
                'excerpt' => 'Speed captures the first click, yet durable audience loyalty belongs to newsrooms that verify context before publishing.',
                'body' => $this->essayBody(
                    'Digital media incentives routinely reward whoever posts a headline first rather than whoever explains a complex shift most accurately. Yet readers overwhelmed by fragmented alerts increasingly seek calm, reliable synthesis.',
                    'Separating Signal From Noise',
                    'Responsible journalism distinguishes clearly between confirmed facts, informed analysis, and unresolved questions—even when doing so means resisting sensational framing.',
                    'Trust Compounds Slowly',
                    'Correction transparency, clean source attribution, and readable prose remain competitive moats that automated aggregation cannot easily replicate.'
                ),
                'featured' => true,
                'hours_ago' => 15,
            ],
            [
                'category' => 'opinion',
                'title' => 'Opinion: Building Durable Public Institutions Alongside Rapid Private Innovation',
                'slug' => 'opinion-durable-public-institutions-private-innovation',
                'image' => $pickImage(['uploads/editorial/politics_governance.jpg', 'uploads/2026/09/opinion_policy_test.jpg']),
                'alt' => 'Public institutions and civic infrastructure reflection',
                'excerpt' => 'Dynamic entrepreneurship flourishes fastest when paired with predictable courts, open standards, and reliable civic utilities.',
                'body' => $this->essayBody(
                    'Public debate sometimes frames private enterprise and public capacity as opposing forces. In practice, vibrant commercial ecosystems depend heavily on foundational civic reliability.',
                    'The Quiet Infrastructure of Commerce',
                    'Standardized land records, timely contract dispute resolution, reliable freight corridors, and credible product safety testing quietly lower transaction risk for every business founder.',
                    'Investing for Multi-Decade Horizons',
                    'Balanced economic stewardship pairs market openness with patient investment in institutional capability and technical education.'
                ),
                'hours_ago' => 44,
            ],

            // LIFESTYLE (adding 3 explainers -> 4 total)
            [
                'category' => 'lifestyle',
                'title' => 'Editorial Guide: Biophilic Architecture and Daylight Design in Modern Workspaces',
                'slug' => 'editorial-guide-biophilic-architecture-daylight-workspaces',
                'image' => $pickImage(['uploads/editorial/lifestyle_urban.jpg', 'uploads/editorial/startup_studio.jpg']),
                'alt' => 'Tree-lined urban architecture and sunlit workspace terrace',
                'excerpt' => 'Natural ventilation, acoustic zoning, and shaded outdoor courtyards elevate daily wellbeing in dense cities.',
                'body' => $this->essayBody(
                    'Architects and urban planners are rethinking enclosed glass office boxes in favor of spaces that welcome daylight, fresh air circulation, and natural materials.',
                    'Acoustic Calm Alongside Open Collaboration',
                    'While open-plan studios encourage spontaneous conversation, balancing them with quiet reading rooms and sound-absorbing timber surfaces protects deep concentration.',
                    'Shaded Walkable Precincts',
                    'Connecting ground-floor cafes, pedestrian greenways, and bicycle storage makes daily commutes healthier and integrates workplaces back into lively neighborhoods.'
                ),
                'hours_ago' => 16,
            ],
            [
                'category' => 'lifestyle',
                'title' => 'Explainer: Why Walkable Neighborhoods and Mixed-Use Streets Anchor Urban Livability',
                'slug' => 'explainer-walkable-neighborhoods-mixed-use-urban-livability',
                'image' => $pickImage(['uploads/editorial/lifestyle_urban.jpg']),
                'alt' => 'Serene mixed-use walkable city promenade',
                'excerpt' => 'Pairing housing, local grocers, parks, and transit stops within short walks cuts daily commute stress and supports local commerce.',
                'body' => $this->essayBody(
                    'Single-use zoning forced millions of urban residents into long daily car commutes simply to reach parks, libraries, or grocery stores.',
                    'Designing Around Safe Pedestrians',
                    'Continuous shaded footpaths, calmer neighborhood speed zones, and accessible transit shelters transform everyday errands into pleasant neighborhood routines across all age groups.',
                    'Resilient Street Economies',
                    'Steady foot traffic throughout morning and evening hours sustains independent bookstores, bakeries, and community gathering spaces.'
                ),
                'hours_ago' => 38,
            ],
            [
                'category' => 'lifestyle',
                'title' => 'Editorial Guide: Intentional Digital Habits for Sustainable Focus Outside Work Hours',
                'slug' => 'editorial-guide-intentional-digital-habits-sustainable-focus',
                'image' => $pickImage(['uploads/editorial/lifestyle_urban.jpg', 'uploads/1781634429_6a31957d44115_Millennium_Newsroom.png']),
                'alt' => 'Calm modern lifestyle terrace and reading space',
                'excerpt' => 'Practical boundary habits—batching alerts and protecting analog downtime—help professionals avoid continuous connectivity fatigue.',
                'body' => $this->essayBody(
                    'Always-on messaging tools blur the boundary between urgent escalation and routine background chatter, draining attention long after work hours end.',
                    'Asynchronous Etiquette',
                    'Teams that adopt clear escalation channels for genuine emergencies can let routine emails and project notes wait cleanly until morning focus blocks.',
                    'Protecting Offline Rest',
                    'Swapping late-night screen scrolling for outdoor walks, print reading, or unhurried family meals restores cognitive clarity sustainably.'
                ),
                'hours_ago' => 60,
            ],

            // NEWS (adding 3 explainers -> 4 published + existing 1 draft)
            [
                'category' => 'news',
                'title' => 'Explainer: How Multi-Modal Freight Corridors Cut Regional Logistics Friction',
                'slug' => 'explainer-multi-modal-freight-corridors-logistics-friction',
                'image' => $pickImage(['uploads/editorial/india_infrastructure.jpg', 'uploads/editorial/world_trade.jpg']),
                'alt' => 'Modern rail and multi-modal logistics infrastructure',
                'excerpt' => 'Coordinating dedicated rail freight, expressways, and dry ports streamlines cargo handoffs for domestic producers.',
                'body' => $this->essayBody(
                    'Moving industrial goods efficiently depends not just on highway speed, but on how seamlessly cargo transfers between factory gates, rail terminals, and coastal ports.',
                    'Eliminating Empty Return Miles',
                    'Integrated container parks and standardized digital customs documents let logistics operators pair inbound raw materials with outbound finished shipments.',
                    'Lower Emissions Per Ton-Kilometer',
                    'Shifting bulk and containerized long-haul freight onto electrified rail networks improves schedule reliability while reducing fuel exposure.'
                ),
                'breaking' => true,
                'hours_ago' => 9,
            ],
            [
                'category' => 'news',
                'title' => 'Editorial Guide: Early-Warning Telemetry and Urban Flood Preparedness Systems',
                'slug' => 'editorial-guide-early-warning-telemetry-urban-flood-preparedness',
                'image' => $pickImage(['uploads/editorial/environment_energy.jpg', 'uploads/editorial/india_infrastructure.jpg']),
                'alt' => 'Resilient civic infrastructure and environmental monitoring',
                'excerpt' => 'Combining hyperlocal rainfall sensors, stormwater mapping, and coordinated emergency alerts protects vulnerable city districts.',
                'body' => $this->essayBody(
                    'Intense short-duration cloudbursts increasingly challenge legacy urban storm drains designed decades ago for gentler seasonal rainfall patterns.',
                    'Real-Time Drainage Monitoring',
                    'Automated water-level gauges inside critical underpasses and pumping stations give municipal control rooms early visibility before road corridors flood.',
                    'Restoring Natural Retention Basins',
                    'Protecting urban wetlands, permeable parks, and desilted storm channels absorbs peak runoff alongside engineered concrete culverts.'
                ),
                'hours_ago' => 27,
            ],
            [
                'category' => 'news',
                'title' => 'Explainer: How Digital Identity and Consent Rails Simplify Public Service Access',
                'slug' => 'explainer-digital-identity-consent-rails-public-services',
                'image' => $pickImage(['uploads/2026/09/banking_digital_test.jpg', 'uploads/editorial/technology_infra.jpg']),
                'alt' => 'Digital public infrastructure and citizen service connectivity',
                'excerpt' => 'Verifiable digital credentials cut paperwork queues for citizens while giving individuals clear audit visibility.',
                'body' => $this->essayBody(
                    'Public service delivery historically required repeated physical attestation of residence, academic certificates, and bank details across separate offices.',
                    'Reusable Verifiable Documents',
                    'Digital document vaults allow residents to share tamper-evident records electronically with verified institutions without relinquishing control of underlying files.',
                    'Offline Assisted Access Remains Vital',
                    'Designing inclusive public systems keeps assisted neighborhood service counters available alongside mobile apps so elderly or offline citizens are never excluded.'
                ),
                'hours_ago' => 46,
            ],

            // INDIA (4 evergreen explainers)
            [
                'category' => 'india',
                'title' => 'India Explainer: Inside Digital Public Infrastructure and Open Payment Rails',
                'slug' => 'india-explainer-digital-public-infrastructure-open-payment-rails',
                'image' => $pickImage(['uploads/editorial/india_infrastructure.jpg', 'uploads/2026/09/banking_digital_test.jpg']),
                'alt' => 'Modern elevated transit and digital infrastructure in India',
                'excerpt' => 'How interoperable identity, instant payment switches, and consent layers enable competition across banks and fintech startups.',
                'body' => $this->essayBody(
                    'Rather than leaving core digital plumbing inside closed proprietary silos, public-protocol rails allow competing private apps, commercial banks, and public agencies to interoperate through open specifications.',
                    'Unbundling Identity, Payments, and Consent',
                    'Separating identity verification from instant bank-to-bank settlement lets small merchants accept instant digital payments without complex proprietary hardware contracts.',
                    'Account Aggregator Data Portability',
                    'Consent-based financial data sharing enables small businesses to present verified cash-flow histories digitally when applying for formal credit.'
                ),
                'featured' => true,
                'hours_ago' => 11,
            ],
            [
                'category' => 'india',
                'title' => 'India Explainer: Elevated Metro Networks and Transit-Oriented Urban Growth',
                'slug' => 'india-explainer-elevated-metro-networks-transit-oriented-growth',
                'image' => $pickImage(['uploads/editorial/india_infrastructure.jpg', 'uploads/editorial/lifestyle_urban.jpg']),
                'alt' => 'Modern elevated metro rail station at sunrise',
                'excerpt' => 'Connecting rapid rail corridors with last-mile feeder buses and walkable station zones determines daily ridership success.',
                'body' => $this->essayBody(
                    'Rapid urban rail construction across metropolitan and tier-two Indian cities aims to offer predictable, climate-controlled commutes insulated from road congestion.',
                    'Last-Mile Connectivity Determines Ridership',
                    'Even sleek metro lines underperform if commuters face unsafe pedestrian crossings or uncoordinated feeder transport outside station exits. Shaded walkways, unified smart cards, and electric shuttle loops bridge the final two kilometers.',
                    'Solar Integration on Station Roofs',
                    'Modern transit authorities increasingly deploy rooftop solar generation on depots and stations to offset daytime traction and station lighting loads.'
                ),
                'hours_ago' => 23,
            ],
            [
                'category' => 'india',
                'title' => 'India Explainer: Renewable Grid Integration, Transmission Corridors, and Storage',
                'slug' => 'india-explainer-renewable-grid-integration-transmission-storage',
                'image' => $pickImage(['uploads/2026/09/clean_energy_test.jpg', 'uploads/editorial/environment_energy.jpg']),
                'alt' => 'Clean energy grid transformation infrastructure in India',
                'excerpt' => 'Delivering solar and wind generation smoothly into evening peak demand relies on high-voltage transmission and storage.',
                'body' => $this->essayBody(
                    'Expanding clean generation capacity in sunny western states and windy coastal corridors marks only the first phase of energy transition; integrating variable megawatts safely into national grids is the complex engineering task.',
                    'High-Voltage Interregional Transmission',
                    'Dedicated green-energy transmission corridors move surplus daytime solar generation across regional balancing zones before curtailment becomes necessary.',
                    'Co-Located Batteries and Pumped Hydro',
                    'Pairing solar parks with multi-hour battery storage and pumped hydro projects shifts afternoon power cleanly into evening residential and commercial demand peaks.'
                ),
                'hours_ago' => 35,
            ],
            [
                'category' => 'india',
                'title' => 'India Explainer: Scaling Electronics Assembly Into Domestic Component Depth',
                'slug' => 'india-explainer-electronics-assembly-domestic-component-depth',
                'image' => $pickImage(['uploads/editorial/technology_infra.jpg', 'uploads/editorial/india_infrastructure.jpg']),
                'alt' => 'Precision electronics manufacturing and industrial technology',
                'excerpt' => 'Moving beyond final device assembly toward precision enclosures, circuit boards, and testing ecosystems anchors value chains.',
                'body' => $this->essayBody(
                    'Final consumer electronics assembly generates rapid factory employment, yet deeper domestic value addition depends on building competitive sub-tier ecosystems.',
                    'Precision Tooling and Component Clusters',
                    'Printed circuit boards, precision connectors, power adapters, and optical assemblies thrive when industrial parks combine customs-bonded warehouses with reliable uninterrupted power.',
                    'Technical Workforce Partnerships',
                    'Collaborations between polytechnic institutes and manufacturing clusters prepare diploma engineers for quality testing and surface-mount automation roles.'
                ),
                'hours_ago' => 54,
            ],

            // WORLD (4 evergreen explainers)
            [
                'category' => 'world',
                'title' => 'World Explainer: How Maritime Chokepoints Ripple Through Global Freight Markets',
                'slug' => 'world-explainer-maritime-chokepoints-global-freight-markets',
                'image' => $pickImage(['uploads/editorial/world_trade.jpg', 'uploads/2026/09/business_growth_test.jpg']),
                'alt' => 'Deep-water international container port and gantry cranes',
                'excerpt' => 'Rerouting container vessels adds sailing days, tightens global vessel capacity, and reshapes marine insurance underwriting.',
                'body' => $this->essayBody(
                    'Over four-fifths of global merchandise trade by volume travels by sea, funneled through a handful of narrow straits and interoceanic canals linking major manufacturing and consumer hubs.',
                    'Capacity Absorption From Longer Voyages',
                    'When shipping lines divert vessels around longer alternative capes, each round trip consumes extra days at sea, effectively absorbing active fleet capacity worldwide and tightening container turnaround schedules.',
                    'Supply Inventory Adjustments',
                    'Retailers and industrial manufacturers respond by bringing seasonal orders forward and diversifying regional port gateways.'
                ),
                'featured' => true,
                'hours_ago' => 13,
            ],
            [
                'category' => 'world',
                'title' => 'World Explainer: Cross-Border Fast Payment Links and Correspondent Banking Friction',
                'slug' => 'world-explainer-cross-border-payment-links-correspondent-banking',
                'image' => $pickImage(['uploads/2026/09/banking_digital_test.jpg', 'uploads/editorial/world_trade.jpg']),
                'alt' => 'Global payment interoperability and international trade clearing',
                'excerpt' => 'Interlinking domestic instant payment switches trims multi-day settlement hops, currency spreads, and remittance fees.',
                'body' => $this->essayBody(
                    'Sending money across national borders traditionally relies on chains of correspondent banks across different time zones, adding settlement lag and opaque intermediary fees.',
                    'Direct Bilateral and Multilateral Links',
                    'Central banks and payment operators increasingly connect domestic fast-payment networks directly using ISO 20022 messaging standards, enabling transparent foreign-exchange quotes upfront.',
                    'Compliance Without Slowing Settlement',
                    'Automated sanctions and anti-money-laundering screening integrated into standardized payment messages helps institutions satisfy regulatory checks swiftly.'
                ),
                'hours_ago' => 29,
            ],
            [
                'category' => 'world',
                'title' => 'World Explainer: Critical Minerals Processing and Clean Energy Supply Security',
                'slug' => 'world-explainer-critical-minerals-processing-supply-security',
                'image' => $pickImage(['uploads/editorial/environment_energy.jpg', 'uploads/editorial/world_trade.jpg']),
                'alt' => 'Global renewable energy and mineral supply chain outlook',
                'excerpt' => 'Refining capacity—not just raw ore extraction—determines resilience across grid batteries, wind turbines, and power electronics.',
                'body' => $this->essayBody(
                    'Public commentary often focuses on mine ownership for lithium, copper, nickel, and rare earths, yet chemical refining and precursor processing remain even more geographically concentrated.',
                    'Long Permitting and Processing Timelines',
                    'Building environmentally compliant refining plants requires substantial water stewardship, metallurgical engineering talent, and stable multi-year offtake demand.',
                    'Urban Mining and Battery Recycling',
                    'Closed-loop hydrometallurgical recycling of retired grid and mobility batteries provides a growing secondary source of battery-grade metals.'
                ),
                'hours_ago' => 45,
            ],
            [
                'category' => 'world',
                'title' => 'World Explainer: Semiconductor Fabrication Geography and Supply Chain Interdependence',
                'slug' => 'world-explainer-semiconductor-fabrication-geography-interdependence',
                'image' => $pickImage(['uploads/editorial/technology_infra.jpg', 'uploads/editorial/world_trade.jpg']),
                'alt' => 'Global semiconductor engineering and hardware trade networks',
                'excerpt' => 'No single nation controls every stage of chip design, lithography optics, specialty chemicals, fabrication, and packaging.',
                'body' => $this->essayBody(
                    'Modern semiconductors represent one of humanity’s most geographically specialized manufacturing chains, crisscrossing continents between software architecture, wafer fabrication, and final testing.',
                    'Beyond Leading-Edge Nodes',
                    'Automotive power electronics, medical sensors, and industrial microcontrollers depend overwhelmingly on mature process nodes rather than leading-edge smartphone silicon, making balanced fab investment crucial.',
                    'Advanced Packaging Complexity',
                    'Chiplet architectures and heterogeneous packaging increasingly drive system efficiency alongside transistor shrinking.'
                ),
                'hours_ago' => 62,
            ],

            // SCIENCE & INNOVATION (4 evergreen explainers)
            [
                'category' => 'science-and-innovation',
                'title' => 'Science Explainer: Grid-Scale Battery Chemistries Beyond Conventional Lithium-Ion',
                'slug' => 'science-explainer-grid-scale-battery-chemistries-beyond-lithium',
                'image' => $pickImage(['uploads/editorial/science_innovation.jpg', 'uploads/2026/09/clean_energy_test.jpg']),
                'alt' => 'Clean-room energy storage materials laboratory',
                'excerpt' => 'Stationary utility storage prioritizes cycle longevity, thermal safety, and abundant elements over ultra-light weight.',
                'body' => $this->essayBody(
                    'While electric vehicles demand compact, lightweight battery packs to maximize driving range, stationary utility substations face completely different engineering priorities.',
                    'Sodium-Ion, LFP, and Flow Batteries',
                    'Lithium iron phosphate (LFP) dominates short-to-medium duration grid installations due to thermal stability, while sodium-ion and vanadium or iron-air flow batteries target multi-hour and multi-day energy shifting using abundant raw inputs.',
                    'Testing Long-Duration Economics',
                    'Utilities compare levelized cost of storage across thousands of charge cycles rather than upfront cell price per kilowatt-hour alone.'
                ),
                'trending' => true,
                'hours_ago' => 17,
            ],
            [
                'category' => 'science-and-innovation',
                'title' => 'Science Explainer: Earth-Observation Satellites in Precision Agriculture and Water Audits',
                'slug' => 'science-explainer-earth-observation-satellites-agriculture-water',
                'image' => $pickImage(['uploads/editorial/science_innovation.jpg', 'uploads/editorial/environment_energy.jpg']),
                'alt' => 'Precision scientific monitoring and satellite innovation',
                'excerpt' => 'Multispectral orbital imaging maps soil moisture stress, crop vigor, and reservoir levels without costly ground surveys.',
                'body' => $this->essayBody(
                    'Advances in compact satellite constellations and multispectral optical sensors allow agricultural researchers and water boards to monitor vast river basins weekly.',
                    'Detecting Crop Stress Early',
                    'Near-infrared reflectance shifts signal plant moisture stress or nutrient deficiency days before visual yellowing becomes obvious across fields, helping agronomists target irrigation and fertilizer precisely.',
                    'Open Public Calibration Data',
                    'Combining orbital measurements with district weather stations turns raw imagery into actionable seasonal advisories.'
                ),
                'hours_ago' => 33,
            ],
            [
                'category' => 'science-and-innovation',
                'title' => 'Science Explainer: Materials Engineering Pathways to Low-Carbon Cement and Steel',
                'slug' => 'science-explainer-materials-engineering-low-carbon-cement-steel',
                'image' => $pickImage(['uploads/editorial/science_innovation.jpg', 'uploads/editorial/india_infrastructure.jpg']),
                'alt' => 'Materials science facility developing sustainable structural inputs',
                'excerpt' => 'Supplementary cementitious blends and direct-reduction industrial furnaces tackle heavy-industry emissions.',
                'body' => $this->essayBody(
                    'Cement and primary steel form the structural backbone of modern bridges, hospitals, and housing, yet high-heat chemical reactions make heavy construction materials among the hardest sectors to decarbonize.',
                    'Clinker Substitution Chemistry',
                    'Replacing portions of energy-intensive Portland clinker with calcined clay, fly ash, or ground slag maintains structural strength while cutting process emissions substantially.',
                    'Electrified and Hydrogen Reduction Pilots',
                    'Electric arc recycling and clean-fuel direct reduction furnaces represent major engineering pathways under industrial scale-up.'
                ),
                'hours_ago' => 49,
            ],
            [
                'category' => 'science-and-innovation',
                'title' => 'Science Explainer: Genomics and Biomarker Screening in Preventive Oncology',
                'slug' => 'science-explainer-genomics-biomarker-screening-preventive-oncology',
                'image' => $pickImage(['uploads/editorial/healthcare_research.jpg', 'uploads/editorial/science_innovation.jpg']),
                'alt' => 'Genomics research and clinical laboratory',
                'excerpt' => 'Targeted molecular diagnostics help clinicians match therapies cleanly to tumor biology while sparing healthy tissue.',
                'body' => $this->essayBody(
                    'Rapid declines in sequencing cost have moved molecular profiling from specialized university studies closer to routine oncology treatment planning.',
                    'Matching Therapy to Molecular Subtypes',
                    'Identifying actionable genetic markers enables physicians to prioritize targeted therapies or immunotherapies likely to benefit specific tumor profiles rather than applying uniform broad regimens.',
                    'Ensuring Clinical Validation Rigor',
                    'Peer-reviewed prospective trials remain essential to confirm that sensitive early biomarker signals translate into genuine patient survival benefits without unnecessary overtreatment.'
                ),
                'hours_ago' => 64,
            ],

            // ENVIRONMENT & SUSTAINABILITY (4 evergreen explainers)
            [
                'category' => 'environment-and-sustainability',
                'title' => 'Environment Explainer: Urban Heat Island Mitigation Through Cool Roofs and Canopy Cover',
                'slug' => 'environment-explainer-urban-heat-island-mitigation-cool-roofs',
                'image' => $pickImage(['uploads/editorial/environment_energy.jpg', 'uploads/editorial/lifestyle_urban.jpg']),
                'alt' => 'Green hills, solar arrays, and climate-resilient design',
                'excerpt' => 'Reflective roof coatings, permeable pavements, and native urban tree corridors meaningfully trim summer peak cooling loads.',
                'body' => $this->essayBody(
                    'Dark asphalt roads and unshaded concrete rooftops absorb intense daytime solar radiation and re-emit heat deep into the night, raising neighborhood temperatures noticeably above surrounding rural land.',
                    'Reflective Surfaces and Passive Shading',
                    'High-albedo reflective roof coatings and exterior window shading substantially lower indoor peak temperatures in top-floor apartments and clinics, cutting afternoon air-conditioning spikes.',
                    'Native Street Tree Canopies',
                    'Continuous multi-species street tree corridors cool pedestrian paths through direct shade and evapotranspiration while absorbing stormwater.'
                ),
                'hours_ago' => 19,
            ],
            [
                'category' => 'environment-and-sustainability',
                'title' => 'Environment Explainer: Circular Industrial Water Reuse and Zero-Liquid-Discharge Systems',
                'slug' => 'environment-explainer-circular-industrial-water-reuse-zld',
                'image' => $pickImage(['uploads/editorial/environment_energy.jpg', 'uploads/2026/09/clean_energy_test.jpg']),
                'alt' => 'Sustainable environmental resource management landscape',
                'excerpt' => 'Closed-loop membrane filtration lets factories recycle process water repeatedly while easing pressure on municipal aquifers.',
                'body' => $this->essayBody(
                    'Textile dyeing, paper mills, data center cooling towers, and chemical plants consume large volumes of freshwater in regions experiencing rising seasonal water stress.',
                    'Membrane Filtration and Treated Municipal Reuse',
                    'Advanced reverse-osmosis and ultrafiltration skids recover treated industrial effluent for cooling and boiler reuse, paired in many industrial zones with municipal sewage treatment plants supplying non-potable industrial grade water.',
                    'Energy Balance Management',
                    'Engineering teams monitor membrane energy use carefully alongside freshwater savings to optimize overall lifecycle sustainability.'
                ),
                'hours_ago' => 37,
            ],
            [
                'category' => 'environment-and-sustainability',
                'title' => 'Environment Explainer: Why Reliable Clean Firm Power Complements Solar and Wind Buildouts',
                'slug' => 'environment-explainer-clean-firm-power-complements-solar-wind',
                'image' => $pickImage(['uploads/2026/09/clean_energy_test.jpg', 'uploads/editorial/environment_energy.jpg']),
                'alt' => 'Wind turbines and utility solar generation landscape',
                'excerpt' => 'Balancing weather-dependent renewables with round-the-clock clean firm generation keeps grids stable across seasons.',
                'body' => $this->essayBody(
                    'Low-cost solar panels and wind turbines excel at supplying affordable daytime and seasonal electricity, yet multi-day cloud cover or calm winter evenings require dispatchable grid capacity.',
                    'Portfolio Diversity Lowers System Costs',
                    'Grid modeling consistently shows that combining variable renewables with long-duration storage, hydro, geothermal, and firm low-carbon baseload capacity reduces overbuild requirements dramatically.',
                    'Modernizing Distribution Transformers',
                    'Smart substation automation and bidirectional feeders prepare neighborhood grids for rooftop solar exports alongside evening EV charging.'
                ),
                'hours_ago' => 53,
            ],
            [
                'category' => 'environment-and-sustainability',
                'title' => 'Environment Explainer: Designing Blended Climate Adaptation Finance for Coastal Cities',
                'slug' => 'environment-explainer-blended-climate-adaptation-finance-cities',
                'image' => $pickImage(['uploads/editorial/environment_energy.jpg', 'uploads/editorial/world_trade.jpg']),
                'alt' => 'Renewable landscape and resilient coastal planning',
                'excerpt' => 'Concessional guarantees and municipal green bonds help crowd private capital into flood barriers and resilient water grids.',
                'body' => $this->essayBody(
                    'While solar and wind farms attract commercial debt through predictable power-purchase revenues, resilience projects such as mangrove restoration, seawalls, and storm drainage yield avoided losses rather than direct user tolls.',
                    'Concessional First-Loss Capital',
                    'Development banks and sovereign resilience funds increasingly pair low-cost first-loss tranches with municipal bonds to lower borrowing spreads for verified urban adaptation upgrades.',
                    'Transparent Resilience Metrics',
                    'Clear engineering verification and measurable risk-reduction metrics attract long-horizon pension and insurance capital.'
                ),
                'hours_ago' => 66,
            ],
        ];

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($articles as $item) {
            $category = $categoriesBySlug->get($item['category']);
            if (! $category) {
                continue;
            }

            if (Blog::where('slug', $item['slug'])->exists()) {
                $skippedCount++;
                continue;
            }

            $publishedAt = now()->subHours($item['hours_ago'] ?? 12);
            $wordCount = str_word_count(strip_tags($item['body']));

            Blog::create([
                'user_id' => $admin->id,
                'category_id' => $category->id,
                'author_id' => $deskAuthor->id,
                'title' => $item['title'],
                'slug' => $item['slug'],
                'excerpt' => $item['excerpt'],
                'content' => $item['body'],
                'featured_image' => $item['image'],
                'featured_image_alt' => $item['alt'],
                'meta_title' => Str::limit($item['title'], 62, '') . ' | MILLENNIUM NEWSROOM',
                'meta_description' => Str::limit($item['excerpt'], 155),
                'meta_keywords' => $category->name . ', MILLENNIUM NEWSROOM, explainer, news analysis',
                'robots_meta' => 'index,follow,max-image-preview:large',
                'is_published' => true,
                'status' => 'published',
                'is_featured' => (bool) ($item['featured'] ?? false),
                'is_breaking' => (bool) ($item['breaking'] ?? false),
                'is_trending' => (bool) ($item['trending'] ?? false),
                'reading_time' => max(2, (int) ceil($wordCount / 220)),
                'views_count' => ($item['trending'] ?? false) ? rand(180, 420) : rand(35, 160),
                'published_at' => $publishedAt,
            ]);

            $createdCount++;
        }

        Cache::flush();

        if ($this->command) {
            $this->command->info("EditorialPortalSeeder finished: {$createdCount} created, {$skippedCount} skipped.");
        }
    }

    private function essayBody(string $intro, string $h2One, string $pOne, string $h2Two, string $pTwo): string
    {
        return sprintf(
            "<p>%s</p>\n<h2>%s</h2>\n<p>%s</p>\n<h2>%s</h2>\n<p>%s</p>",
            e($intro),
            e($h2One),
            e($pOne),
            e($h2Two),
            e($pTwo)
        );
    }
}
