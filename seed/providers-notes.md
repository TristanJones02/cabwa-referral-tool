# providers.json: notes for review

Source: `CLC-Chart-21.10.2026-MERGED-TEST.pdf` (30 pages, footer "List of WA Community Legal Centres October 2026").
38 organisations, in chart order. Page numbers are PDF pages.

## Things to check with the source or the organisation

These are the ones most likely to give a member of the public wrong information.

1. **Red Gum Justice (p11-12): the chart contradicts itself on wills.** Services list "Wills" (p12), but Comments say "Do not assist with: - Wills" (p11). Both are kept verbatim. The `wills` topic is set because it is in the services list, so confirm which one is right.
2. **Red Gum Justice (p11-12): the chart contradicts itself on criminal matters.** Comments say "Do not assist with: ... Criminal matters", but services include "Criminal injuries compensation". That is probably fine (CIC is not criminal defence), but `criminal` is in areas only because of CIC.
3. **Circle Green (p5): it is unclear what the second "No Fee" covers.** It sits beside the "Privacy & Security / Break lease" tenancy rows, where the CaLD/migration eligibility text also starts. It may cover Legal Migration Advice or some tenancy items, which conflicts with "Tenancy Advice $40". Fees are kept as `No Fee\nTenancy Advice $40 (can be waived/ hardship)\nNo Fee`.
4. **Circle Green (p4): office hours read "9.00am - 400pm".** This is a typo in the chart (probably 4.00pm). Kept verbatim.
5. **CAB (p7): a fee reads "Responding to Requisitions $500$2,200".** The separator is missing (probably $500-$2,200). Kept verbatim.
6. **Encompass Mirrabooka (p20): document preparation reads "$20100".** The Joondalup row prints "$20- $100". Kept verbatim.
7. **ALSWA (p3): Derby and Broome share one number, 9192 1189.** This may be a copy error in the chart.
8. **Pilbara Newman (p22) and Pilbara South Hedland (p22) share 9140 1613, and Karratha and Roebourne share 9185 5899.** These look intentional (shared lines) but are worth checking.
9. **Law Access Ltd (p14-15) and Working Women's Centre WA (p30): the chart says "CABWA can provide a referral." but also prints a public phone number (6488 8725 / 9272 8800) and a website.** `referral_only_via` is set from the chart text, but it is unclear whether the public can contact them directly.
10. **Great Southern (p13): wills.** The eligibility column mentions "For wills, enduring power of attorney & guardianship", but "Wills" is not in their services list. The `wills` topic is left out.
11. **Peel (p21): "Advanced Health directive- Only Doctors will assist clients for medical advice."** It is unclear whether Peel does advance health directives. The `advance-health-directive` topic is left out.
12. **Sussex Street Night Clinic (p27) is "NOT AVAILABLE UNTIL FURTHER NOTICE".** It is kept as an entry with no services, areas or topics. You may want to drop it or flag it inactive.

## Text that is cut off, garbled or misplaced in the chart (kept verbatim)

- **p1, p2, p6, p8, p9, p10, p11, p12, p13, p14, p15, p16, p17, p21, p22, p30:** missing-glyph boxes (□) where the original used Wingdings bullets. These were treated as heading markers and dropped.
- **p1: "Liaison with Department of Child / Protection and Family Support".** The text wraps oddly and is joined as one item.
- **p4, Circle Green: "Terminations or evictions (including advice on court processes".** The closing bracket is missing.
- **p5, Circle Green: "dependant on the legal issue"** (sic).
- **p6, CAB: "Tax Help (July – October) □Low-cost legal advice:".** Two items run together on one line. They are split into a "Tax Help (July – October)" item and a "Low-cost legal advice:" heading.
- **p6, CAB: "Criminal law (Defendants".** The closing bracket is missing.
- **p6, CAB: the "Concession $80" fee does not say what it applies to.** It most likely means the $100 legal advice / EPA/EPG appointment.
- **p7, CCLS:** both URLs wrap across lines. They were joined as `https://clswa.org.au/telephone-advice-line/` and `https://clswa.org.au/ourservices/financialabuselegal-service/`. The second one may really be `our-services/financial-abuse-legal-service/`, because hyphens at line breaks cannot be told apart. **Test this URL.**
- **p8, CCLS: "personal guarantees • Debt collection conduct".** A bullet is jammed mid-line, so "Debt collection conduct" appears twice (Financial Law Matters and FALS). Both are kept.
- **p8, EDO:** bullets do not line up with the text, so the five service lines are an interpretation of the layout.
- **p8, FVPLS: hours "9am4pm" and "9am2pm".** The dashes are missing. Kept verbatim.
- **p9, FVPLS: "Violence Restraining Orders (VRO’s)"** (sic).
- **p9-10, Fremantle:** the website prints as "fremantle.wa.gov.au/ fclc" and was joined to `fremantle.wa.gov.au/fclc`. The Comments list after "Evening service ... By appointment only." (Criminal Matters, Civil Matters, Inheritance wills and estates, Family Matters, Employment Law, Restraining orders, Personal injuries) has no heading. It is probably the evening-service matter list, and is kept verbatim in comments.
- **p10: "Tenancy (advice only)" sits in its own small row before Goldfields.** It was placed with Fremantle.
- **p11, Red Gum: "Passport and travel applications’".** There is a stray apostrophe. Kept.
- **p12, Red Gum: a lone "Child support" row sits just before Great Southern.** It was placed with Red Gum's "Armadale outreach" block, but it is unclear whether it belongs to the outreach list or the main list.
- **p13, Great Southern: "Albany Regional Prison and Pardelup Prison Form"** (probably "Farm"). Also "Extraordinary Drivers Licenses" and "Credit and debit" (sic).
- **p14, KCLS:** the Organisation cell is a sentence ("Kimberley Community Legal Services (KCLS) is an independent, notfor-profit community legal and social support service in the Kimberley region of Western Australia."). The name is cut at "(KCLS)" and the rest goes in comments. The heading "Care and Protection:" sits above tenancy/estates/consumer items that are not care-and-protection matters. It is kept as printed, but it looks like a layout error.
- **p15, Legal Yarn:** the URL prints "legalaid.wa.gov.au/ge t-legal-help/legal-yarn" and was joined to `legalaid.wa.gov.au/get-legal-help/legal-yarn`. "Interpreters available (via AIWA) / Hearing impaired: call via National Relay Service" were printed in the Contact column and are moved to comments.
- **p15-16, Marninwarntikura:** the headings "Women’s Shelter:" and "Marnin Family support & Legal Unit:" are run into the preceding lines with glyph boxes. They were split out as headings. "Referrals to for trauma..." (sic).
- **p16, Men’s Legal Service:** the website prints "menslegalservice.org. au" and was joined to `menslegalservice.org.au`. "Mediation:" is jammed onto the end of the DV line and was treated as a heading. No address or hours are given.
- **p17, MHLC: "Assistance with the ‘Start Court’."** This is probably the START Court. Kept verbatim.
- **p17-19, MIDLAS:** the eligibility column ends "City of Bayswater - etc.", so the catchment list is open-ended. "9:30am12pm" (sic).
- **p19, Encompass Joondalup and Mirrabooka:** the Organisation cell reads "(Formerly) Northern Suburbs Community Legal Centre", which is stored in `formerly`. Both rows have the same name, so "(Joondalup)" and "(Mirrabooka)" are kept in `name` to keep slugs unique.
- **p19, Encompass Mirrabooka: "retraining orders"** (sic, restraining).
- **p20-21, Peel:** the services have no bullets. "Civil / Law:-" is split over two lines and joined as "Civil Law:-". The Address column also contains hours ("Mandurah: Mon, Tues, Thu, Fri") and "Falcon: coming soon". Boddington is listed as outreach with no address or hours. "Closed for lunch 12:301:00 PM" (sic).
- **p22, Pilbara Newman: "Outreach from South Headland"** (sic, Hedland). The org is printed as "Pilbara Community Legal Centre (Newman)", while the other three are "...Legal Services". Kept as printed.
- **p23, SCALES: "Tenancy and public housing:- (Residential tenants / only) FVRO, VRO & MRO".** Two items share a line. They were split as "Tenancy and public housing:- (Residential tenants only)" and "FVRO, VRO & MRO". "Divorce/separation (NO property settlements or financial disputes" is missing its closing bracket.
- **p24, SWCLC:** the Comments URL prints "https://www.swclc.org. a u/dutylawyerservice" and was joined to `https://www.swclc.org.au/dutylawyerservice`.
- **p24, Street Law:** the website prints "streetlawcentre.org.a u" and was joined to `streetlawcentre.org.au`. There is no main address, only outreach centres, so `address` is empty.
- **p25, Subiaco Justice Centre:** the website prints "https://www.subiaco. legal/" and was joined to `https://www.subiaco.legal/`. **Test this URL.** They have no phone, and the chart says contact is "Via website only".
- **p26, Sussex Street CLC:** bullets are misaligned, and "Individual Disability Advocacy Financial Counselling" is printed as two unbulleted lines. They were split into "Individual Disability Advocacy" and "Financial Counselling". "Family law (Divorce, Separation, Children Matters and Domestic Violence, including Restraining Orders)" is kept as one item. The eligibility text "earn less $50,000 per annum" and "earn $75,000 annum" is sic. The p27 Comments cell holds only "-".
- **p27, WRAS:** "overthe-phone" (sic). The TTY line "TTY: call 133 677 then ask for 0448 108 528" was split into label and number.
- **p29, WLSWA:** the Contact column prints "Service: / For Djinda / 9200 2202" out of order. It was read as label "For Djinda Service". "Sexual Assault Legal Service WA" and "Working Women’s Centre WA" are hyperlinks in the services column with no URL text, and are kept as items. "inperson" (sic).
- **p30, Working Women’s Centre: "Women experience workrelated issues."** (sic). Kept.
- **p30, Youth Legal Services:** the website prints "youthlegalserviceinc.c om.au" and was joined to `youthlegalserviceinc.com.au`.

## Choices made when mapping the fields

- **Phone labels:** a label is set only where the chart prints one next to the number (town, "Perth Reception", "Main line", "TTY", and so on). Unlabelled numbers, including 1800/1300 numbers, have `label: ""`. No "Freecall" labels were invented.
- **Hours vs comments:** office, phone and appointment hours went to `hours`. Everything else in the Comments column went to `comments` or `excludes`. Where the Contact or Address column held notes (no walk-in, interpreters, call-back websites), they went to `address` or `comments`.
- **Excludes:** these are verbatim "do not assist / does not advise / cannot help" text. Some also stay in comments or eligibility where they were printed there.
- **`age_max: 24` for Youth Legal Services** comes from "under 25 years".

### Rules flags: where I did not set a flag even though the text mentions it

- **Fremantle (p9-10):** "Eligibility criteria: - Financially disadvantaged - CaLD - Homeless ... - Any other extenuating circumstances" reads as a list of alternatives, so `low_income` is false and the list is in `rules.other`.
- **Subiaco Justice Centre (p25):** low income / unemployed / Centrelink / pension / homeless / Aboriginal / family violence read as alternatives. No flags are set, and the list is in `rules.other`.
- **Circle Green (p4):** "disadvantaged in their access to legal services" is about access, not means, so `low_income` is false.
- **Great Southern (p13):** the first appointment is open to everyone, and only follow-up is means tested, so `low_income` is false.
- **CCLS (p7):** only the Financial Abuse Legal Service stream is women-only, so `women` is false.
- **Marninwarntikura (p15):** "indigenous women and families", so `women` is false and `aboriginal` is true.
- **MHLC (p17):** "Must have diagnosed mental illness" is in `rules.other`, and `disability` is false. Decide whether mental illness should count as disability in the tool.
- **Men’s Legal Service (p16):** there is no `men` flag, so "available to men" is in `rules.other`.

### Rules flags: where I set a flag and you may want to check it

- `low_income: true` where the chart says means tested / low income / disadvantaged / limited means: Ashurst, Goldfields, Red Gum, Encompass Joondalup ("Means tested after first appt."), Peel, Pilbara Karratha and Roebourne ("Means tested – case by case basis"), SCALES, SWCLC ("may be waived"), Sussex Street, Wheatbelt and WLSWA ("Disadvantaged women").
- Encompass Mirrabooka has no means test in its eligibility column; the comment only says "priority to low-income earner". So `low_income` is false there, but true for Joondalup.
- `women: true` for WLSWA and Working Women’s Centre.

### Regions (only where the mapping is certain)

- **Red Gum:** set to `perth-metro`. Darling Downs and Serpentine are in the Shire of Serpentine-Jarrahdale, which is officially in the Peel region. `peel` was not added. Decide whether to add it.
- **Fremantle:** set to `perth-metro`. "Welfare rights – Open to South West" probably means the south-west metro area, not the South West region, so `south-west` was not added.
- **Regional Alliance West:** eligibility says only "Geraldton", but they have a Carnarvon office and Gascoyne outreach (Exmouth, Denham), so it is set to `mid-west` + `gascoyne`.
- **WRAS:** set to `statewide`, because Centrelink and Social Security Prosecution Assistance are "Across WA". Tenancy is limited to the listed inner/western Perth suburbs, which are in `rules.other`. A tenancy query from outside those suburbs will still match unless the tool checks `rules.other`.
- **Sussex Street CLC:** no catchment is stated except "Tenancy issues for south west metro area", so `regions` is `[]`.
- **CAB:** set to `statewide`, from "No income, asset or geographical restrictions."
- **Left empty (`[]`) because the chart states no catchment:** AFLS, Legal Yarn, Men’s Legal Service, EDO, Working Women’s Centre and Subiaco Justice Centre.
- **Statewide because the chart says "in WA" / "Western Australia":** ALSWA, CCLS, Law Access, MHLC, Street Law, WLSWA and Youth Legal Services.

### Topics

- Generic "Tenancy (tenants only)" / "Tenant advocacy" was mapped to `private-rental`. Public housing was mapped only where the chart names it (Circle Green, SCALES, WRAS).
- EDO's representation for "criminal offences at protests" is not tagged `criminal`/`charged-court`, so the tool will not send general criminal matters there.
- Encompass "consumer law; minor contractual consumer disputes" was mapped to `faulty-goods`. "Debts" items were left to the `consumer-debt` area with no specific topic.

## Suggested new topics (services that fit no current topic key)

- `centrelink-social-security` (welfare rights, Centrelink appeals, Social Security prosecution): WRAS, Fremantle, Peel, Sussex Street Armadale, MIDLAS
- `coronial`: ALSWA
- `scams` and `financial-abuse`: CCLS
- `ndis`: MIDLAS, Peel
- `migrant-settlement` (non-visa settlement support): Goldfields, Pilbara Karratha and South Hedland
- `foi-id-documents` (Freedom of Information, birth certificate/ID): Street Law
- `superannuation` (early release, survivorship): Street Law, Great Southern
- `personal-injury` / `professional-negligence` / `legal-costs` / `building-disputes`: Subiaco Justice Centre, Encompass
- `climate-change`, `modern-slavery`, `racial-justice`: Ashurst (partly covered by `human-rights` / `discrimination`)
- `minor-civil-claims` / `contracts`: Wheatbelt, SCALES, Youth Legal Services, Subiaco
- `work-and-development-permit` (fines): MIDLAS (currently tagged `fines`)
- `local-government`: Goldfields
- `leaving-home`: Youth Legal Services
- `pro-bono-referral`: Law Access (it currently has no topics)
