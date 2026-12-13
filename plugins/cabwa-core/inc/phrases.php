<?php
/**
 * Everyday words for plain-words search. A volunteer types what the client
 * says ("landlord's kicking me out, I'm 17, on Centrelink, live in Bunbury")
 * and assets/understand.js suggests the legal area, topic and client details.
 * No AI: phrase lists, light word stemming, one-letter typo tolerance and
 * negation ("no DV"). Nothing typed leaves the browser.
 *
 * Area and topic phrases are defaults: each cabwa_area term has an
 * "Everyday words" box in wp-admin (term meta cabwa_phrases), and once that
 * is saved it replaces these. Client-detail phrases stay in code because
 * they set the eligibility answers.
 *
 * Phrases are matched in any case, on word stems ("evicted" = "eviction"),
 * and may have up to two other words between their words ("kicked me out"
 * matches "kicked out"). Longer phrases win over shorter ones.
 */

defined( 'ABSPATH' ) || exit;

/** @return array<string, string[]> area or topic slug => phrases */
function cabwa_default_phrases(): array {
	return array(
		/* ---------- Family law ---------- */
		'family-law'                => array( 'family law', 'family court', 'federal circuit court', 'my ex', 'ex partner', 'ex husband', 'ex wife', 'ex boyfriend', 'ex girlfriend', 'former partner', 'de facto', 'defacto', 'family lawyer', 'family matter', 'family dispute', 'marriage', 'married', 'relationship ended', 'relationship breakdown', 'split', 'broke up', 'break up', 'breakup' ),
		'separation-divorce'        => array( 'separation', 'separated', 'separating', 'divorce', 'divorcing', 'get divorced', 'want a divorce', 'split up', 'leaving my husband', 'leaving my wife', 'leaving my partner', 'left my husband', 'left my wife', 'left my partner', 'marriage over', 'end the marriage', 'divorce papers', 'divorce application', 'apply for divorce', 'serve divorce', 'married overseas', 'separated under one roof', 'annulment', 'marriage certificate' ),
		'parenting'                 => array( 'custody', 'shared custody', 'sole custody', 'full custody', 'access to my kids', 'access to my children', 'see my kids', 'see my children', 'see the kids', 'contact with my kids', 'contact with my children', 'parenting orders', 'parenting plan', 'consent orders', 'kids live with', 'children live with', 'who the kids live with', 'week on week off', 'handover', 'changeover', 'won\'t let me see', 'stopping me seeing', 'keeping the kids', 'kept the kids', 'withholding the children', 'relocate with the kids', 'move away with the kids', 'move interstate with', 'school holidays with', 'equal shared parental responsibility', 'best interests of the child', 'family report', 'independent children\'s lawyer', 'icl', 'parental responsibility', 'my son', 'my daughter', 'newborn', 'father\'s rights', 'dad wants', 'mum won\'t let', 'contravention' ),
		'child-support'             => array( 'child support', 'csa', 'child support agency', 'services australia child support', 'maintenance', 'child maintenance', 'not paying child support', 'won\'t pay child support', 'child support assessment', 'child support debt', 'binding child support agreement', 'limited child support agreement', 'school fees', 'paying for the kids', 'support payments' ),
		'property-settlement'       => array( 'property settlement', 'property division', 'split the property', 'split assets', 'dividing assets', 'divide the house', 'the house after separation', 'matrimonial home', 'family home', 'superannuation split', 'super split', 'binding financial agreement', 'bfa', 'prenup', 'prenuptial', 'spousal maintenance', 'joint mortgage', 'who gets the house', 'sell the house', 'assets and debts', 'financial orders', 'de facto property' ),
		'grandparents'              => array( 'grandparent', 'grandparents', 'grandchild', 'grandchildren', 'grandkids', 'grandson', 'granddaughter', 'see my grandkids', 'see my grandchildren', 'nanna', 'grandma', 'grandmother', 'grandfather', 'grandpa', 'aunty raising', 'kinship care', 'raising my grandchildren', 'family contact', 'relative wants contact' ),
		'recovery-orders'           => array( 'recovery order', 'took the kids', 'taken the kids', 'took my child', 'taken my child', 'won\'t return the kids', 'won\'t bring the kids back', 'didn\'t return the children', 'abducted', 'abduction', 'child abduction', 'hague convention', 'airport watch list', 'airport watchlist', 'passport for my child', 'child passport', 'travel overseas with the kids', 'take the kids overseas', 'stop the kids leaving', 'location order', 'location of the children' ),
		'family-court'              => array( 'family court', 'family court of western australia', 'fcwa', 'court application', 'initiating application', 'response to initiating application', 'affidavit', 'first court date', 'family court hearing', 'family court orders', 'subpoena', 'interim orders', 'final orders', 'court documents', 'self represented', 'representing myself', 'duty lawyer family court', 'family court form' ),
		'family-mediation'          => array( 'mediation', 'family mediation', 'family dispute resolution', 'fdr', 'fdrp', 'section 60i', '60i certificate', 'mediator', 'relationships australia', 'family relationship centre', 'parenting mediation', 'negotiate with my ex', 'come to an agreement', 'agree on parenting' ),
		'child-protection'          => array( 'child protection', 'dcp', 'dcpfs', 'department of communities', 'department for child protection', 'communities took my kids', 'kids taken', 'children taken', 'kids removed', 'children removed', 'removed my baby', 'taken into care', 'foster care', 'foster carer', 'protection order', 'protection application', 'children\'s court', 'care plan', 'reunification', 'case worker', 'caseworker', 'signs of safety', 'safety plan meeting', 'out of home care', 'welfare check on my kids' ),

		/* ---------- Tenancy and housing ---------- */
		'tenancy-housing'           => array( 'tenancy', 'tenant', 'renting', 'rental', 'lease', 'landlord', 'property manager', 'real estate agent', 'real estate', 'the agent', 'housing', 'apartment', 'residential tenancies', 'tenancy wa', 'circle green', 'consumer protection', 'magistrates court tenancy', 'where i live', 'my place' ),
		'private-rental'            => array( 'private rental', 'renting privately', 'rental agreement', 'tenancy agreement', 'lease agreement', 'fixed term lease', 'periodic lease', 'break lease', 'breaking my lease', 'break the lease', 'end my lease', 'rent increase', 'rent went up', 'rent rise', 'rent arrears', 'behind on rent', 'behind in rent', 'can\'t pay rent', 'cannot pay rent', 'rent owing', 'inspection', 'routine inspection', 'entry without notice', 'landlord came in', 'privacy landlord', 'sublet', 'subletting', 'co-tenant', 'flatmate', 'housemate', 'name on the lease', 'take my name off the lease', 'rental application', 'pets in rental', 'minimum standards', 'condition report', 'property condition report' ),
		'public-housing'            => array( 'public housing', 'housing department', 'department of housing', 'homeswest', 'housing authority', 'communities housing', 'government housing', 'housing commission', 'priority housing', 'public housing waitlist', 'housing waitlist', 'housing transfer', 'housing debt', 'tenant liability', 'disruptive behaviour', 'three strikes', 'disruptive behaviour management', 'dbms', 'housing officer', 'social housing', 'remote community housing' ),
		'community-housing'         => array( 'community housing', 'housing provider', 'foundation housing', 'access housing', 'communicare housing', 'housing choices', 'transitional housing', 'supported accommodation', 'not for profit housing', 'affordable housing' ),
		'residential-park'          => array( 'caravan park', 'caravan', 'residential park', 'lifestyle village', 'park home', 'site agreement', 'long stay', 'long stay tenant', 'mobile home', 'transportable home', 'relocatable home', 'park operator', 'lifestyle village owner', 'site fees', 'retirement village' ),
		'boarding-lodging'          => array( 'boarder', 'lodger', 'boarding', 'lodging', 'boarding house', 'rooming house', 'rent a room', 'renting a room', 'room in a house', 'live with the owner', 'living with the owner', 'share house with the owner', 'homeowner kicked me out', 'board and lodging' ),
		'bond'                      => array( 'bond', 'security bond', 'rental bond', 'bond refund', 'bond back', 'get my bond back', 'won\'t return my bond', 'keeping my bond', 'kept my bond', 'bond claim', 'bond dispute', 'bond administrator', 'bond disposal', 'bond lodgement', 'deductions from bond', 'cleaning costs', 'carpet cleaning', 'final inspection', 'outgoing inspection', 'damage claim', 'pet bond' ),
		'eviction'                  => array( 'eviction', 'evict', 'evicted', 'evicting', 'kicked out', 'kick me out', 'thrown out', 'chucked out', 'turfed out', 'locked out', 'changed the locks', 'notice to vacate', 'notice of termination', 'termination notice', 'breach notice', 'form 1b', 'form 1c', '60 days notice', '30 days notice', 'landlord wants me out', 'landlord wants the house back', 'have to move out', 'got to move out', 'move out by', 'told to leave', 'told to move', 'asked to leave', 'leave the property', 'vacate', 'vacant possession', 'possession order', 'termination order', 'bailiff', 'sheriff', 'warrant of possession', 'losing my home', 'lose my home', 'lease not renewed', 'not renewing the lease', 'end of lease', 'selling the house', 'house is being sold', 'owner moving back in', 'no grounds', 'no reason eviction' ),
		'repairs'                   => array( 'repairs', 'repair', 'maintenance', 'urgent repairs', 'not fixed', 'won\'t fix', 'refuses to fix', 'needs fixing', 'leak', 'leaking', 'leaking roof', 'roof leaks', 'mould', 'mold', 'damp', 'hot water', 'no hot water', 'hot water system', 'air conditioner', 'aircon', 'plumbing', 'blocked toilet', 'sewerage', 'electrical fault', 'power points', 'pests', 'cockroaches', 'termites', 'rats', 'mice', 'smoke alarm', 'security screens', 'locks broken', 'unsafe house', 'falling apart', 'rent reduction', 'repair order' ),
		'homelessness'              => array( 'homeless', 'homelessness', 'nowhere to live', 'nowhere to go', 'nowhere to stay', 'no home', 'sleeping rough', 'rough sleeping', 'sleeping in my car', 'living in my car', 'living in a car', 'sleeping on the street', 'couch surfing', 'couchsurfing', 'staying with friends', 'emergency accommodation', 'crisis accommodation', 'shelter', 'hostel', 'tent', 'camping', 'at risk of homelessness', 'about to be homeless', 'entrypoint', 'entry point', 'motel', 'temporary accommodation' ),

		/* ---------- Criminal ---------- */
		'criminal'                  => array( 'criminal', 'crime', 'police', 'cops', 'arrested', 'arrest', 'charged', 'charge', 'charges', 'offence', 'offense', 'criminal record', 'conviction', 'convicted', 'spent conviction', 'police record', 'police clearance', 'aboriginal legal service' ),
		'charged-court'             => array( 'charged with', 'been charged', 'got charged', 'facing charges', 'court date', 'going to court', 'have to go to court', 'magistrates court', 'district court', 'supreme court', 'children\'s court', 'summons', 'court summons', 'court notice', 'bail', 'bail conditions', 'breach of bail', 'plead guilty', 'plead not guilty', 'plea', 'sentencing', 'sentence', 'duty lawyer', 'first appearance', 'appearance notice', 'assault', 'common assault', 'stealing', 'theft', 'shoplifting', 'burglary', 'drugs', 'drug charge', 'possession', 'cannabis', 'meth', 'drink driving', 'drug driving', 'dui', 'traffic offence', 'damage', 'criminal damage', 'trespass', 'disorderly', 'breach of restraining order', 'breach of vro', 'fraud', 'move on notice', 'infringement notice police', 'prohibited weapon', 'knife', 'community based order', 'cbo', 'intensive supervision order', 'iso', 'suspended sentence', 'appeal conviction', 'spent conviction application' ),
		'prisoners'                 => array( 'prison', 'in prison', 'jail', 'gaol', 'locked up', 'custody', 'in custody', 'remand', 'on remand', 'prisoner', 'inmate', 'casuarina', 'hakea', 'bandyup', 'acacia', 'wooroloo', 'karnet', 'boronia', 'greenough prison', 'roebourne prison', 'broome prison', 'west kimberley prison', 'eastern goldfields prison', 'albany prison', 'bunbury prison', 'banksia hill', 'unit 18', 'detention', 'juvenile detention', 'parole', 'parole board', 'prisoners review board', 'released from prison', 'getting out of prison', 'visiting someone in prison', 'family member in prison', 'son in prison', 'partner in prison' ),
		'police-complaints'         => array( 'complain about police', 'complaint about police', 'police complaint', 'police misconduct', 'police brutality', 'police assaulted me', 'police bashed', 'police harassment', 'harassed by police', 'police racism', 'racial profiling', 'unlawful arrest', 'wrongful arrest', 'false arrest', 'unlawful search', 'strip search', 'police took my phone', 'police seized', 'excessive force', 'tasered', 'capsicum spray', 'pepper spray', 'police officer was rude', 'ccc', 'corruption and crime commission', 'internal affairs', 'police watchdog', 'death in custody' ),
		'criminal-injuries'         => array( 'criminal injuries compensation', 'criminal injuries', 'victim compensation', 'victims of crime compensation', 'compensation for assault', 'injured in an assault', 'i was assaulted', 'was attacked', 'victim of crime', 'victim of assault', 'victim support', 'victim impact statement', 'compensation claim', 'assessor of criminal injuries', 'cic claim' ),

		/* ---------- Family and domestic violence ---------- */
		'family-violence'           => array( 'family violence', 'domestic violence', 'domestic abuse', 'family abuse', 'dv', 'fdv', 'fv', 'abusive relationship', 'abusive partner', 'abusive husband', 'abusive wife', 'abusive boyfriend', 'violent partner', 'violent husband', 'violent ex', 'abuse', 'abused', 'abuser', 'violence at home', 'hits me', 'hit me', 'hitting me', 'beats me', 'bashed me', 'punched me', 'choked me', 'strangled me', 'strangulation', 'pushed me', 'hurt me', 'threatened me', 'threatens me', 'threatened to kill', 'scared of my partner', 'afraid of my partner', 'scared of my ex', 'afraid of my ex', 'scared of him', 'afraid of him', 'scared for my safety', 'not safe at home', 'controlling', 'controlling behaviour', 'coercive control', 'coercive', 'jealous and controlling', 'won\'t let me leave', 'won\'t let me see my friends', 'checks my phone', 'tracks my phone', 'tracking me', 'emotional abuse', 'psychological abuse', 'verbal abuse', 'financial abuse', 'economic abuse', 'takes my money', 'controls the money', 'sexual abuse', 'sexual assault', 'rape', 'raped', 'family member hurt me', 'son is violent', 'daughter is violent', 'violent son', 'violent teenager', 'adolescent violence', 'intimate partner violence', 'ipv' ),
		'restraining-orders'        => array( 'restraining order', 'vro', 'fvro', 'violence restraining order', 'family violence restraining order', 'misconduct restraining order', 'mro', 'police order', 'protection order', 'avo', 'intervention order', 'interim order', 'final order hearing', 'apply for a restraining order', 'get a restraining order', 'restraining order application', 'served with', 'objection to restraining order', 'object to the order', 'breach of restraining order', 'breached the order', 'variation of restraining order', 'cancel the restraining order', 'vary the order', 'magistrates court restraining order', 'telephone application', 'no contact order' ),
		'fv-support'                => array( 'victim', 'victim of domestic violence', 'support for victims', 'women\'s refuge', 'womens refuge', 'refuge', 'safe house', 'crisis line', 'women\'s domestic violence helpline', '1800respect', 'fleeing', 'fled', 'escaped', 'escape', 'need to leave him', 'need to get out', 'need to get away', 'leave safely', 'leaving an abusive', 'counselling for abuse', 'dv advocate', 'family violence service', 'family violence support', 'safe at home', 'safety', 'staying safe' ),
		'safety-planning'           => array( 'safety plan', 'safety planning', 'plan to leave', 'escape plan', 'leave safely', 'change the locks', 'security upgrade', 'safe at home program', 'personal alarm', 'tracking device', 'spyware', 'he knows where i am', 'he found me', 'turned up at my house', 'keeps turning up', 'stalking', 'stalked', 'stalker', 'following me', 'watching me', 'harassing me', 'harassment', 'keeps messaging', 'keeps calling', 'threatening texts', 'threatening messages' ),
		'responding-allegations'    => array( 'restraining order against me', 'vro against me', 'fvro against me', 'order against me', 'served with a restraining order', 'got served', 'been served', 'accused of domestic violence', 'accused of family violence', 'false allegations', 'false accusations', 'false restraining order', 'lying about me', 'made up allegations', 'object to the vro', 'contest the restraining order', 'perpetrator', 'respondent', 'charged with breach', 'behaviour change program', 'men\'s behaviour change' ),

		/* ---------- Young people ---------- */
		'youth'                     => array( 'young person', 'young people', 'youth', 'teenager', 'teen', 'adolescent', 'minor', 'student', 'school', 'high school', 'year 10', 'year 11', 'year 12', 'kicked out of home', 'left home', 'leaving home', 'parents kicked me out', 'my parents', 'under 18', 'under 25', 'juvenile', 'youth justice', 'youth court', 'children\'s court', 'school suspension', 'suspended from school', 'expelled', 'exclusion from school', 'apprentice', 'first job', 'uni student', 'tafe', 'youth allowance', 'independent', 'emancipation', 'leaving care', 'aged out of care', 'centrelink independent rate', 'sexting', 'nudes', 'image based abuse', 'cyberbullying', 'online bullying' ),

		/* ---------- Wills, estates and guardianship ---------- */
		'wills-estates'             => array( 'will', 'wills', 'estate', 'deceased estate', 'inheritance', 'inherit', 'executor', 'executrix', 'beneficiary', 'someone died', 'passed away', 'died', 'death', 'funeral', 'my mum died', 'my dad died', 'my mother died', 'my father died', 'my husband died', 'my wife died', 'my partner died', 'public trustee', 'trustee', 'guardian', 'capacity', 'dementia', 'alzheimer\'s', 'aged care', 'nursing home', 'older person', 'elderly parent', 'elderly mother', 'elderly father' ),
		'wills'                     => array( 'make a will', 'making a will', 'write a will', 'writing a will', 'do a will', 'update my will', 'change my will', 'new will', 'need a will', 'no will', 'without a will', 'died without a will', 'intestate', 'intestacy', 'will kit', 'witness a will', 'informal will', 'codicil', 'contest a will', 'contesting a will', 'challenge the will', 'left out of the will', 'family provision', 'family provision claim', 'not provided for' ),
		'probate'                   => array( 'probate', 'grant of probate', 'apply for probate', 'probate application', 'probate registry', 'supreme court probate', 'administer the estate', 'administering an estate', 'wind up the estate', 'distribute the estate', 'executor duties', 'small estate', 'access their bank account', 'bank account of someone who died', 'transfer the house after death', 'transmission application', 'requisitions' ),
		'letters-of-administration' => array( 'letters of administration', 'letter of administration', 'administrator of the estate', 'no executor', 'estate without a will', 'next of kin', 'who inherits', 'who gets the estate', 'intestate estate', 'administration application' ),
		'power-of-attorney'         => array( 'power of attorney', 'enduring power of attorney', 'epa', 'attorney', 'general power of attorney', 'manage my finances', 'manage mum\'s money', 'manage dad\'s money', 'look after mum\'s finances', 'sign on behalf', 'financial decisions for', 'revoke power of attorney', 'misusing power of attorney', 'attorney stealing' ),
		'guardianship'              => array( 'guardianship', 'enduring power of guardianship', 'epg', 'guardianship order', 'administration order', 'state administrative tribunal', 'sat', 'sat hearing', 'public advocate', 'office of the public advocate', 'lost capacity', 'lacks capacity', 'decision making capacity', 'can\'t make decisions', 'medical decisions for', 'lifestyle decisions', 'where mum lives', 'move dad into care', 'substitute decision maker', 'supported decision making' ),
		'advance-health-directive'  => array( 'advance health directive', 'ahd', 'advance care plan', 'advance care planning', 'end of life', 'end of life care', 'medical treatment wishes', 'refuse treatment', 'do not resuscitate', 'dnr', 'not for resuscitation', 'voluntary assisted dying', 'vad', 'palliative', 'palliative care', 'life support' ),
		'elder-abuse'               => array( 'elder abuse', 'abuse of an older person', 'older person abuse', 'granny abuse', 'son taking mum\'s money', 'taking her pension', 'taking his pension', 'taking their pension', 'taking her money', 'taking his money', 'son is taking', 'daughter is taking', 'using her card', 'using his card', 'daughter taking dad\'s money', 'family taking my pension', 'taking my pension', 'stealing from mum', 'stealing from dad', 'pressured to sign', 'pressured to change will', 'assets for care', 'granny flat arrangement', 'granny flat', 'living with my son', 'my kids won\'t leave', 'adult son won\'t leave', 'neglect of an older person', 'aged care abuse', 'advocare', 'elder abuse helpline' ),

		/* ---------- Neighbours, property and strata ---------- */
		'neighbourhood-strata'      => array( 'neighbour', 'neighbor', 'neighbours', 'neighbors', 'next door', 'neighbour dispute', 'neighbour from hell', 'property dispute', 'boundary', 'boundary dispute', 'easement', 'council', 'local council', 'shire', 'by laws', 'bylaws' ),
		'fences-trees-noise'        => array( 'fence', 'dividing fence', 'boundary fence', 'fence dispute', 'share the cost of the fence', 'fence fell down', 'retaining wall', 'tree', 'trees', 'overhanging branches', 'branches', 'roots', 'tree roots', 'leaves in my gutter', 'tree fell', 'noise', 'noisy neighbours', 'loud music', 'parties', 'barking dog', 'dog barking', 'barking', 'dog attack', 'dog attacked', 'nuisance', 'smoke', 'smoke from neighbours', 'cctv pointing at my house', 'camera pointing', 'drainage', 'water runoff', 'overlooking', 'privacy screen', 'parking in front of my driveway', 'blocking my driveway', 'verge' ),
		'strata'                    => array( 'strata', 'strata title', 'strata company', 'strata manager', 'strata council', 'body corporate', 'owners corporation', 'strata levies', 'levies', 'special levy', 'strata by laws', 'common property', 'agm', 'strata meeting', 'unit owner', 'apartment owner', 'strata dispute', 'sat strata', 'short stay in strata', 'airbnb in my building', 'pets in strata' ),
		'community-mediation'       => array( 'community mediation', 'mediation with neighbour', 'mediate', 'mediator', 'resolve a dispute', 'dispute resolution', 'sort it out', 'talk it through', 'conflict with neighbour', 'conflict resolution', 'disagreement', 'falling out' ),

		/* ---------- Community support ---------- */
		'community-support'         => array( 'help with money', 'money problems', 'financial hardship', 'hardship', 'struggling', 'struggling financially', 'can\'t afford', 'cannot afford', 'advocate', 'advocacy', 'support worker', 'community services', 'emergency relief', 'food vouchers', 'food bank', 'bills', 'utility bills', 'power bill', 'electricity bill', 'water bill', 'gas bill', 'synergy', 'water corporation', 'horizon power', 'hardship utility grant', 'hugs' ),
		'financial-counselling'     => array( 'financial counselling', 'financial counsellor', 'financial counseling', 'budget', 'budgeting', 'debts piling up', 'too many debts', 'overwhelmed by debt', 'in debt', 'debt', 'debts', 'bankrupt', 'bankruptcy', 'debt agreement', 'part 9', 'part ix', 'personal insolvency', 'afsa', 'creditors', 'owe money', 'owing money', 'national debt helpline', 'hardship arrangement', 'payment plan', 'mortgage stress', 'behind on my mortgage', 'mortgage arrears', 'repossess', 'repossession', 'gambling debts' ),
		'nils'                      => array( 'no interest loan', 'no interest loans', 'nils', 'nil interest loan', 'interest free loan', 'loan for a fridge', 'loan for a car', 'loan for a washing machine', 'step up loan', 'small loan', 'good shepherd', 'need a loan' ),
		'tax-help'                  => array( 'tax help', 'tax return', 'lodge my tax', 'lodging tax', 'tax help program', 'ato', 'tax office', 'mygov tax', 'tax debt', 'tax bill', 'haven\'t done my tax', 'years of tax returns', 'abn', 'gst', 'bas', 'tax file number', 'tfn' ),
		'justice-of-peace'          => array( 'justice of the peace', 'jp', 'witness a document', 'witness my signature', 'certify documents', 'certified copy', 'certified copies', 'statutory declaration', 'stat dec', 'stat declaration', 'affidavit signed', 'sign a document', 'witness signature' ),
		'disability-advocacy'       => array( 'disability advocacy', 'disability advocate', 'ndis', 'ndis plan', 'ndis appeal', 'ndis review', 'ndis rejected', 'ndis access request', 'support coordinator', 'plan manager', 'ndia', 'aat ndis', 'art ndis', 'disability support', 'disability services', 'carer', 'my carer', 'support worker', 'accessibility', 'reasonable adjustments', 'disability discrimination', 'dsp', 'disability support pension', 'dsp rejected', 'dsp appeal', 'centrelink appeal', 'centrelink review', 'centrelink debt', 'robodebt', 'welfare rights', 'cut off centrelink', 'payment cancelled', 'payment suspended', 'mutual obligations', 'job provider', 'workforce australia', 'compliance', 'demerit points centrelink', 'overpayment' ),

		/* ---------- Immigration ---------- */
		'immigration'               => array( 'immigration', 'migration', 'visa', 'visas', 'migration agent', 'home affairs', 'department of home affairs', 'immi', 'immiaccount', 'bridging visa', 'visa refused', 'visa refusal', 'visa cancelled', 'visa cancellation', 'visa expired', 'overstayed', 'unlawful non citizen', 'deported', 'deportation', 'removal', 'student visa', 'working holiday visa', 'temporary visa', 'permanent residency', 'sponsor', 'sponsorship', 'employer sponsored', 'partner visa', 'spouse visa', 'prospective marriage visa', 'art migration', 'aat migration', 'tribunal review visa', 'section 501', 'character test', 'migrant', 'new arrival', 'newly arrived', 'refugee', 'asylum seeker', 'cald', 'interpreter', 'need an interpreter', 'english is my second language', 'human trafficking', 'trafficked', 'forced marriage', 'modern slavery' ),
		'protection-visas'          => array( 'protection visa', 'protection visas', '866', 'refugee status', 'asylum', 'seeking asylum', 'asylum seeker', 'temporary protection visa', 'tpv', 'safe haven enterprise visa', 'shev', 'resolution of status', 'ros visa', '851', 'fear of persecution', 'can\'t go back to my country', 'persecuted', 'humanitarian visa', 'refugee visa', 'complementary protection' ),
		'family-reunification'      => array( 'family reunion', 'family reunification', 'bring my family to australia', 'bring my wife to australia', 'bring my husband to australia', 'bring my parents', 'parent visa', 'contributory parent visa', 'child visa', 'sponsor my partner', 'sponsor my family', 'sponsor my parents', 'split family', 'humanitarian family', '202 visa', 'split family provision', 'partner visa domestic violence', 'family violence provisions visa' ),
		'citizenship'               => array( 'citizenship', 'australian citizenship', 'become a citizen', 'apply for citizenship', 'citizenship test', 'citizenship application', 'citizenship ceremony', 'citizenship refused', 'citizenship by descent', 'dual citizenship', 'citizenship certificate', 'passport', 'australian passport' ),

		/* ---------- Environment and animals ---------- */
		'environment-animal'        => array( 'environment', 'environmental', 'animal', 'animals', 'pet', 'pets', 'livestock', 'animal welfare', 'rspca', 'animal cruelty', 'wildlife', 'pollution' ),
		'planning-environment'      => array( 'planning approval', 'development application', 'development approval', 'rezoning', 'zoning', 'building permit', 'building next door', 'development next door', 'mining', 'mining lease', 'native vegetation', 'clearing', 'land clearing', 'bushland', 'wetlands', 'contamination', 'contaminated land', 'pollution', 'air pollution', 'water pollution', 'odour', 'smell from factory', 'industrial noise', 'epa', 'environmental protection', 'heritage', 'aboriginal heritage', 'sacred site', 'fracking', 'fossil fuel', 'public interest environmental' ),
		'wildlife'                  => array( 'wildlife', 'native animals', 'kangaroo', 'kangaroos', 'injured wildlife', 'dolphins', 'whales', 'sharks', 'animal cruelty', 'dog seized', 'dog taken by ranger', 'dangerous dog', 'dog declared dangerous', 'menacing dog', 'dog destruction order', 'ranger', 'pet custody', 'who gets the dog', 'vet bill', 'dog bite', 'cat act', 'dog act' ),

		/* ---------- Motor vehicles and traffic ---------- */
		'traffic'                   => array( 'traffic', 'car', 'vehicle', 'motor vehicle', 'driving', 'motorbike', 'motorcycle', 'truck', 'ute', 'scooter', 'e-scooter', 'cyclist', 'pedestrian', 'department of transport', 'licensing', 'rego', 'registration' ),
		'accidents'                 => array( 'car accident', 'car crash', 'accident', 'crash', 'collision', 'rear ended', 'hit my car', 'someone hit my car', 'hit and run', 'not at fault', 'at fault', 'the other driver', 'other driver\'s insurance', 'uninsured driver', 'no insurance', 'third party property', 'insurance claim car', 'damage to my car', 'smash repairs', 'towing', 'tow truck', 'write off', 'written off', 'personal injury', 'injured in a car accident', 'icwa', 'insurance commission', 'whiplash', 'demand letter', 'letter of demand car', 'small claim car' ),
		'licence'                   => array( 'licence', 'license', 'drivers licence', 'driver\'s licence', 'driving licence', 'licence suspended', 'licence suspension', 'suspended licence', 'license suspended', 'lost my licence', 'lose my licence', 'disqualified', 'disqualification', 'disqualified driver', 'driving while suspended', 'driving without a licence', 'unlicensed', 'demerit points', 'lost points', 'extraordinary licence', 'extraordinary driver\'s licence', 'edl', 'need to drive for work', 'probationary licence', 'p plates', 'learner', 'l plates', 'alcohol interlock', 'interlock', 'licence cancelled', 'fines suspension' ),
		'fines'                     => array( 'fine', 'fines', 'infringement', 'infringement notice', 'speeding fine', 'speeding ticket', 'speed camera', 'red light camera', 'parking fine', 'parking ticket', 'toll', 'fines enforcement', 'fines enforcement registry', 'fer', 'unpaid fines', 'fines debt', 'can\'t pay my fines', 'fine payment plan', 'time to pay', 'work and development permit', 'wdp', 'work off my fines', 'cut out fines', 'licence suspended for fines', 'court fine', 'elect to go to court', 'contest the fine', 'dispute the fine', 'transit fine', 'transperth fine', 'public transport fine', 'council fine' ),

		/* ---------- Consumer, debt and money ---------- */
		'consumer-debt'             => array( 'consumer', 'consumer rights', 'consumer protection', 'accc', 'acl', 'australian consumer law', 'refund', 'warranty', 'scam', 'scammed', 'ripped off', 'debt', 'bank', 'loan', 'credit', 'contract', 'signed a contract', 'cancel a contract', 'cooling off period', 'door to door', 'online shopping', 'business owes me' ),
		'faulty-goods'              => array( 'faulty', 'faulty goods', 'faulty product', 'broken product', 'stopped working', 'doesn\'t work', 'not working', 'defective', 'lemon', 'used car faulty', 'second hand car', 'car dealer', 'dealer won\'t fix', 'refund', 'no refund', 'won\'t refund', 'exchange', 'replacement', 'repair or replace', 'warranty claim', 'extended warranty', 'guarantee', 'consumer guarantee', 'tradie', 'builder', 'building work', 'dodgy builder', 'incomplete work', 'poor workmanship', 'bad workmanship', 'service not provided', 'paid for something', 'never delivered', 'didn\'t arrive', 'online purchase', 'misleading', 'false advertising', 'gym membership', 'cancel membership', 'subscription', 'travel refund', 'airline refund', 'flight cancelled', 'holiday booking', 'furniture', 'mobile phone faulty', 'laptop broken' ),
		'telco'                     => array( 'phone bill', 'mobile bill', 'mobile phone plan', 'internet', 'nbn', 'broadband', 'telstra', 'optus', 'vodafone', 'tpg', 'iinet', 'aussie broadband', 'boost mobile', 'phone contract', 'cancel my phone contract', 'excess data', 'roaming charges', 'phone company', 'internet provider', 'telco', 'tio', 'telecommunications ombudsman', 'phone disconnected', 'internet not working', 'nbn not connected' ),
		'debt-collectors'           => array( 'debt collector', 'debt collectors', 'debt collection', 'collection agency', 'collections', 'debt recovery', 'credit collection', 'collection house', 'harassing me for money', 'keep calling about a debt', 'demanding payment', 'letter of demand', 'final notice', 'default notice', 'default on my credit file', 'debt sold', 'old debt', 'statute barred', 'not my debt', 'court for a debt', 'general procedure claim', 'gpc', 'minor case claim', 'judgment debt', 'property seizure and sale order', 'psso', 'earnings appropriation order', 'garnishee', 'wage garnishee', 'means inquiry', 'bailiff at my door', 'sheriff debt' ),
		'credit-banking'            => array( 'credit card', 'credit cards', 'credit card debt', 'bank', 'banking', 'bank account', 'bank fees', 'overdraft', 'personal loan', 'car loan', 'home loan', 'mortgage', 'refinance', 'credit file', 'credit report', 'credit score', 'credit rating', 'default listing', 'remove a default', 'responsible lending', 'unaffordable loan', 'irresponsible lending', 'bank won\'t help', 'hardship application', 'afca', 'financial complaints authority', 'bank complaint', 'unauthorised transaction', 'card fraud', 'money taken from my account', 'scam bank transfer', 'joint account', 'guarantor', 'guarantee a loan', 'co-signed', 'buy now pay later', 'bnpl', 'afterpay', 'zip pay', 'zippay', 'klarna', 'humm', 'latitude' ),
		'payday-loans'              => array( 'payday loan', 'payday loans', 'pay day loan', 'cash loan', 'small amount loan', 'sacc', 'cash converters', 'nimble', 'money3', 'wallet wizard', 'fast cash', 'quick loan', 'short term loan', 'loan shark', 'pawn', 'pawnbroker', 'pawned', 'book up', 'bookup' ),
		'insurance'                 => array( 'insurance', 'insurer', 'insurance claim', 'claim denied', 'claim rejected', 'insurance won\'t pay', 'insurance refused', 'home insurance', 'contents insurance', 'car insurance', 'comprehensive insurance', 'third party insurance', 'life insurance', 'income protection', 'tpd', 'total and permanent disability', 'insurance in my super', 'travel insurance', 'health insurance', 'funeral insurance', 'excess', 'underinsured', 'storm damage', 'flood damage', 'fire damage', 'insurance assessor', 'insurance complaint' ),
		'consumer-lease'            => array( 'consumer lease', 'rent to buy', 'rent to own', 'rental appliance', 'appliance rental', 'renting a fridge', 'renting a tv', 'renting furniture', 'radio rentals', 'rent the roo', 'mr rental', 'thorn', 'lease a phone', 'lease a laptop', 'household goods lease' ),
		'unpaid-tax'                => array( 'unpaid tax', 'tax debt', 'owe the ato', 'owe tax', 'ato debt', 'tax bill i can\'t pay', 'tax payment plan', 'tax garnishee', 'tax penalty', 'late lodgement penalty', 'tax audit', 'abn debt', 'gst debt', 'director penalty notice', 'super guarantee charge' ),

		/* ---------- Work and discrimination ---------- */
		'employment-discrimination' => array( 'work', 'job', 'employment', 'employer', 'boss', 'workplace', 'employee', 'contractor', 'labour hire', 'fair work', 'fair work commission', 'fwc', 'fair work ombudsman', 'fwo', 'wageline', 'union', 'industrial relations', 'workers compensation', 'workers comp', 'injured at work', 'workplace injury', 'workcover', 'workcover wa' ),
		'dismissal'                 => array( 'dismissal', 'dismissed', 'fired', 'got fired', 'sacked', 'got sacked', 'terminated', 'termination', 'let go', 'lost my job', 'lost my work', 'laid off', 'made redundant', 'redundancy', 'redundant', 'unfair dismissal', 'unfairly dismissed', 'wrongful dismissal', 'unlawful termination', 'general protections', 'constructive dismissal', 'forced to resign', 'pushed out', 'probation', 'final warning', 'warning letter', 'disciplinary meeting', 'show cause', 'stood down', 'suspended from work', 'shifts cut', 'no more shifts', 'hours cut', 'not rostered', 'end of contract', '21 days' ),
		'wages'                     => array( 'wages', 'unpaid wages', 'not paid', 'didn\'t pay me', 'haven\'t been paid', 'underpaid', 'underpayment', 'wage theft', 'cash in hand', 'paid in cash', 'below minimum wage', 'minimum wage', 'award', 'award rate', 'penalty rates', 'overtime', 'unpaid overtime', 'superannuation not paid', 'super not paid', 'unpaid super', 'payslip', 'no payslips', 'annual leave', 'sick leave', 'personal leave', 'leave entitlements', 'long service leave', 'final pay', 'notice pay', 'redundancy pay', 'contract of employment', 'employment contract', 'trial shift', 'unpaid trial', 'internship unpaid', 'sham contracting', 'abn instead of employee', 'rostering', 'no breaks', 'flexible work', 'parental leave', 'maternity leave', 'pregnant at work' ),
		'discrimination'            => array( 'discrimination', 'discriminated', 'discriminating', 'treated differently', 'treated unfairly because', 'racism', 'racist', 'racial discrimination', 'race', 'because of my race', 'because i\'m aboriginal', 'sex discrimination', 'gender discrimination', 'because i\'m a woman', 'pregnancy discrimination', 'because i\'m pregnant', 'age discrimination', 'too old', 'too young', 'disability discrimination', 'because of my disability', 'religious discrimination', 'religion', 'sexuality', 'sexual orientation', 'gay', 'lesbian', 'bisexual', 'transgender', 'trans', 'gender identity', 'lgbt', 'lgbtiq', 'lgbtqia', 'homophobia', 'transphobia', 'marital status', 'family responsibilities', 'carer discrimination', 'equal opportunity', 'equal opportunity commission', 'eoc', 'human rights commission', 'ahrc', 'refused service', 'denied service', 'not allowed in', 'vilification', 'racial vilification' ),
		'sexual-harassment'         => array( 'sexual harassment', 'sexually harassed', 'harassed at work', 'inappropriate touching', 'touched me', 'unwanted touching', 'sexual comments', 'sexual jokes', 'sexual advances', 'asked for sex', 'sexting at work', 'boss harassing me', 'manager harassing me', 'coworker harassing me', 'creepy boss', 'indecent', 'unwanted advances', 'sexual misconduct', 'assaulted at work', 'workplace sexual assault' ),
		'bullying'                  => array( 'bullying', 'bullied', 'bully', 'workplace bullying', 'bullied at work', 'harassed', 'intimidation', 'intimidated', 'yelled at', 'yells at me', 'screamed at', 'belittled', 'humiliated', 'excluded', 'isolated at work', 'toxic workplace', 'hostile workplace', 'micromanaged', 'targeted', 'picked on', 'stop bullying order', 'psychological injury', 'stress claim', 'stress leave', 'mental health at work' ),
		'human-rights'              => array( 'human rights', 'civil rights', 'rights violated', 'my rights', 'freedom of speech', 'protest', 'protest rights', 'privacy', 'privacy breach', 'data breach', 'personal information', 'freedom of information', 'foi', 'government decision', 'ombudsman', 'complaint about government', 'unfair treatment by government', 'stolen generations', 'stolen wages', 'native title', 'land rights', 'deaths in custody', 'solitary confinement', 'cruel treatment' ),

		/* ---------- Mental health and disability ---------- */
		'mental-health-disability'  => array( 'mental health', 'mental illness', 'mentally ill', 'depression', 'depressed', 'anxiety', 'anxious', 'bipolar', 'schizophrenia', 'psychosis', 'ptsd', 'trauma', 'suicidal', 'self harm', 'psychiatric', 'psychiatrist', 'psych ward', 'disability', 'disabled', 'intellectual disability', 'cognitive impairment', 'acquired brain injury', 'abi', 'autism', 'autistic', 'adhd', 'fasd', 'foetal alcohol', 'learning disability' ),
		'mental-health-act'         => array( 'mental health act', 'involuntary', 'involuntary patient', 'involuntary treatment', 'involuntary order', 'inpatient treatment order', 'community treatment order', 'cto', 'scheduled', 'sectioned', 'detained in hospital', 'held in hospital', 'locked ward', 'psychiatric hospital', 'graylands', 'mental health tribunal', 'mht', 'mental health review', 'mental health advocate', 'chief mental health advocate', 'forced medication', 'ect', 'electroconvulsive', 'transport order', 'referral for examination', 'form 1a', 'form 6a', 'mentally impaired accused', 'unfit to plead', 'mental impairment' ),

		/* ---------- Something else ---------- */
		'other'                     => array( 'something else', 'not sure what area', 'don\'t know who to ask', 'general legal advice', 'legal advice', 'lawyer', 'solicitor', 'barrister', 'legal help', 'free legal advice', 'community legal centre', 'clc', 'pro bono' ),
		'defamation'                => array( 'defamation', 'defamed', 'defamatory', 'slander', 'libel', 'lies about me online', 'posted about me', 'facebook post about me', 'review about my business', 'bad review', 'false review', 'ruined my reputation', 'damage my reputation', 'reputation', 'concerns notice', 'trolled', 'online abuse', 'cease and desist' ),
		'redress'                   => array( 'redress', 'redress scheme', 'national redress scheme', 'child sexual abuse in an institution', 'abused as a child', 'abuse as a child', 'abused in care', 'abused in a home', 'abused at school', 'abused by a priest', 'church abuse', 'institutional abuse', 'orphanage', 'children\'s home', 'stolen generations', 'stolen wages', 'stolen wages class action', 'compensation for abuse', 'historical abuse', 'royal commission', 'knowmore' ),
	);
}

/**
 * Client details the text can set: question key => answer => phrases.
 * Only clear words, never a guess. Gender is left to the dropdown except
 * where the client says it of themselves ("I'm a woman").
 *
 * @return array<string, array<string, string[]>>
 */
function cabwa_fact_phrases(): array {
	return array(
		'aboriginal'      => array(
			'yes' => array( 'aboriginal', 'aborigine', 'indigenous', 'torres strait', 'torres strait islander', 'tsi', 'atsi', 'first nations', 'first australians', 'blackfella', 'my mob', 'aboriginal community', 'traditional owner', 'noongar', 'nyoongar', 'nyungar', 'nyoongah', 'yamatji', 'yamaji', 'wongi', 'wongai', 'wongatha', 'martu', 'yawuru', 'bardi', 'nyikina', 'bunuba', 'gooniyandi', 'walmajarri', 'kija', 'miriuwung', 'jaru', 'ngaanyatjarra', 'pitjantjatjara', 'yankunytjatjara', 'spinifex people', 'banjima', 'ngarluma', 'yindjibarndi', 'nyamal', 'kariyarra', 'injibandi', 'palyku', 'ngarla', 'wajarri', 'badimaya', 'nhanda', 'amangu', 'naaguja', 'menang', 'minang', 'wardandi', 'pibelmen', 'wilman', 'kaniyang', 'ballardong', 'whadjuk', 'binjareb', 'pinjarup', 'yued', 'koori', 'murri', 'yolngu', 'anangu', 'als', 'aboriginal legal service', 'afls', 'aboriginal family legal', 'aboriginal medical service', 'derbarl yerrigan', 'aboriginal health' ),
		),
		'family_violence' => array(
			'yes' => array( 'family violence', 'domestic violence', 'domestic abuse', 'dv', 'fdv', 'fv', 'ipv', 'intimate partner violence', 'abusive partner', 'abusive husband', 'abusive wife', 'abusive boyfriend', 'abusive girlfriend', 'abusive ex', 'abusive relationship', 'violent partner', 'violent husband', 'violent ex', 'violent relationship', 'violence at home', 'hits me', 'hit me', 'hitting me', 'beats me', 'beat me', 'bashed me', 'punched me', 'slapped me', 'choked me', 'choking', 'strangled me', 'strangulation', 'pushed me', 'shoved me', 'threatened to kill', 'threatens to kill', 'threatened me with a knife', 'scared of my partner', 'afraid of my partner', 'scared of my husband', 'afraid of my husband', 'scared of my ex', 'afraid of my ex', 'scared of him', 'afraid of him', 'scared of her', 'afraid of her', 'not safe at home', 'coercive control', 'coercive', 'controlling partner', 'controlling husband', 'controlling ex', 'financial abuse', 'economic abuse', 'emotional abuse', 'psychological abuse', 'verbal abuse', 'sexual assault by partner', 'raped by my partner', 'fvro', 'vro', 'violence restraining order', 'family violence restraining order', 'restraining order', 'police order', 'refuge', 'women\'s refuge', 'safe house', 'fleeing', 'fled', 'escaped from', 'survivor', 'victim of domestic violence', 'victim of family violence', 'stalking', 'stalked', 'stalks me', 'tracking my phone', 'tracks my phone', 'spyware on my phone', 'turned up at my house', 'keeps turning up' ),
		),
		'low_income'      => array(
			'yes' => array( 'centrelink', 'on centrelink', 'centrelink payment', 'jobseeker', 'job seeker', 'newstart', 'youth allowance', 'austudy', 'abstudy', 'disability support pension', 'dsp', 'carer payment', 'carer allowance', 'carers payment', 'parenting payment', 'single parent payment', 'single parenting payment', 'age pension', 'pension', 'pensioner', 'aged pension', 'veterans pension', 'dva pension', 'family tax benefit', 'ftb', 'special benefit', 'crisis payment', 'rent assistance', 'commonwealth rent assistance', 'health care card', 'healthcare card', 'concession card', 'pensioner concession card', 'low income health care card', 'low income', 'very low income', 'no income', 'not working', 'unemployed', 'out of work', 'lost my job', 'no job', 'between jobs', 'can\'t afford a lawyer', 'cannot afford a lawyer', 'can\'t afford', 'cannot afford', 'can\'t pay', 'cannot pay', 'no money', 'broke', 'struggling financially', 'financial hardship', 'hardship', 'on benefits', 'welfare', 'on welfare', 'mutual obligations', 'workforce australia', 'job provider', 'homeless', 'sleeping rough', 'couch surfing', 'living in my car', 'food bank', 'emergency relief', 'food vouchers', 'study allowance' ),
		),
		'disability'      => array(
			'yes' => array( 'disability', 'disabled', 'my disability', 'living with disability', 'have a disability', 'ndis', 'ndis participant', 'ndis plan', 'disability support pension', 'dsp', 'wheelchair', 'wheelchair user', 'mobility aid', 'walking frame', 'intellectual disability', 'cognitive disability', 'cognitive impairment', 'learning disability', 'acquired brain injury', 'brain injury', 'abi', 'autism', 'autistic', 'asd', 'aspergers', 'asperger\'s', 'adhd', 'fasd', 'foetal alcohol', 'cerebral palsy', 'multiple sclerosis', 'motor neurone disease', 'spinal injury', 'quadriplegic', 'paraplegic', 'amputee', 'deaf', 'hard of hearing', 'hearing impaired', 'auslan', 'blind', 'vision impaired', 'visually impaired', 'low vision', 'psychosocial disability', 'chronic illness', 'down syndrome', 'epilepsy', 'stroke', 'had a stroke', 'dementia', 'carer for me', 'my support worker', 'support coordinator' ),
		),
		'gender'          => array(
			// Said of the client themselves only.
			'female'     => array( 'i\'m a woman', 'i am a woman', 'she\'s a woman', 'client is a woman', 'female client', 'woman client', 'i\'m female', 'i am female', 'single mum', 'single mother', 'i\'m a mum', 'i am a mum', 'i\'m a mother', 'i am a mother', 'pregnant', 'i\'m pregnant', 'i am pregnant' ),
			'male'       => array( 'i\'m a man', 'i am a man', 'he\'s a man', 'client is a man', 'male client', 'man client', 'i\'m male', 'i am male', 'single dad', 'single father', 'i\'m a dad', 'i am a dad', 'i\'m a father', 'i am a father' ),
			'non-binary' => array( 'non-binary', 'nonbinary', 'non binary', 'enby', 'genderqueer', 'gender fluid', 'genderfluid', 'agender', 'they/them' ),
		),
	);
}

/**
 * Words that set an age group without a number. Numbers ("I'm 17",
 * "17 years old", "aged 70") are read by pattern in understand.js.
 * Each list has a typical age, so the words follow the age groups when
 * CABWA changes them.
 *
 * @return array<string, string[]> age group => phrases
 */
function cabwa_age_phrases(): array {
	$by_age = array(
		15 => array( 'under 18', 'under eighteen', 'minor', 'a minor', 'i\'m a minor', 'teenager', 'teen', 'adolescent', 'high school', 'high school student', 'year 7', 'year 8', 'year 9', 'year 10', 'year 11', 'year 12', 'still at school', 'school student', 'in school', 'my parents kicked me out', 'kicked out of home', 'in care', 'foster kid', 'state ward', 'ward of the state', 'children\'s court', 'juvenile', 'banksia hill' ),
		18 => array( 'just turned 18', 'aged out of care', 'leaving care' ),
		20 => array( 'early twenties', 'early 20s', 'young adult', 'uni student', 'university student', 'tafe student', 'apprentice', 'youth allowance' ),
		25 => array( 'mid twenties', 'mid 20s' ),
		28 => array( 'late twenties', 'late 20s' ),
		35 => array( 'thirties', 'in my 30s', 'in my thirties' ),
		45 => array( 'forties', 'in my 40s', 'in my forties' ),
		55 => array( 'fifties', 'in my 50s', 'in my fifties' ),
		65 => array( 'in my 60s', 'in my sixties', 'sixties' ),
		70 => array( 'pensioner', 'age pension', 'aged pension', 'retired', 'retiree', 'senior', 'seniors card', 'elderly', 'older person', 'older woman', 'older man', 'grandparent', 'grandmother', 'grandfather' ),
		75 => array( 'in my 70s', 'in my seventies', 'seventies' ),
		85 => array( 'aged care', 'nursing home', 'retirement village', 'in my 80s', 'in my eighties', 'in my 90s', 'eighties' ),
	);
	$out = array();
	foreach ( $by_age as $age => $words ) {
		$band         = cabwa_age_band_of( $age );
		$out[ $band ] = array_merge( $out[ $band ] ?? array(), $words );
	}
	return $out;
}

/**
 * Region names and everyday names for parts of WA, on top of the ABS
 * suburb, town and postcode list in data/postcodes.json.
 *
 * @return array<string, string> phrase => region key
 */
function cabwa_region_phrases(): array {
	return array(
		'perth'            => 'perth-metro',
		'perth metro'      => 'perth-metro',
		'metro'            => 'perth-metro',
		'metro area'       => 'perth-metro',
		'metropolitan'     => 'perth-metro',
		'northern suburbs' => 'perth-metro',
		'southern suburbs' => 'perth-metro',
		'eastern suburbs'  => 'perth-metro',
		'western suburbs'  => 'perth-metro',
		'perth hills'      => 'perth-metro',
		'the hills'        => 'perth-metro',
		'swan valley'      => 'perth-metro',
		'peel'             => 'peel',
		'peel region'      => 'peel',
		'south west'       => 'south-west',
		'southwest'        => 'south-west',
		'down south'       => 'south-west',
		'margaret river'   => 'south-west',
		'great southern'   => 'great-southern',
		'wheatbelt'        => 'wheatbelt',
		'avon valley'      => 'wheatbelt',
		'mid west'         => 'mid-west',
		'midwest'          => 'mid-west',
		'murchison'        => 'mid-west',
		'gascoyne'         => 'gascoyne',
		'pilbara'          => 'pilbara',
		'the pilbara'      => 'pilbara',
		'kimberley'        => 'kimberley',
		'the kimberley'    => 'kimberley',
		'kimberly'         => 'kimberley',
		'goldfields'       => 'goldfields-esperance',
		'the goldfields'   => 'goldfields-esperance',
		'kalgoorlie'       => 'goldfields-esperance',
		'kalgoorlie boulder' => 'goldfields-esperance',
		'kal'              => 'goldfields-esperance',
		'hedland'          => 'pilbara',
		'geraldton'        => 'mid-west',
		'gero'             => 'mid-west',
		'busso'            => 'south-west',
		'bunners'          => 'south-west',
		'mandjoogoordap'   => 'peel',
	);
}

/**
 * Single-word place names that are also everyday words or people's names
 * (Boulder, Success, Butler). They only count when typed with a capital,
 * and only these ones: real places people name. Others like "Broke",
 * "Paradise" or "Martin" never set a region.
 */
function cabwa_place_words_allowed(): array {
	return array( 'boulder', 'midland', 'esperance', 'collie', 'capel', 'derby', 'cue', 'york', 'sandstone', 'greenwood', 'spearwood', 'butler', 'success', 'ascot', 'sorrento', 'brunswick', 'bertram', 'telfer', 'kensington', 'manning', 'herdsman', 'crawley', 'burnside', 'hamel', 'serpentine', 'wandering', 'samson', 'singleton', 'hillman', 'palmyra', 'tapping', 'reservoir', 'bateman', 'yalgoo', 'harvey', 'wilson', 'irwin' );
}

/** Place names that are also ordinary words or first names, from data/place-common-words.json. */
function cabwa_place_common_words(): array {
	$file = CABWA_CORE_DIR . 'data/place-common-words.json';
	$list = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	return is_array( $list ) ? $list : array();
}

/** Phrases for one area or topic term: the saved "Everyday words", else the defaults. */
function cabwa_term_phrases( WP_Term $term ): array {
	$saved = get_term_meta( $term->term_id, 'cabwa_phrases', true );
	if ( is_string( $saved ) && '' !== trim( $saved ) ) {
		return cabwa_split_phrases( $saved );
	}
	return cabwa_default_phrases()[ $term->slug ] ?? array();
}

/** One phrase per line (commas also split). Lower case, no blanks or repeats. */
function cabwa_split_phrases( string $text ): array {
	$out = array();
	foreach ( preg_split( '/[\r\n,]+/', $text ) as $p ) {
		$p = strtolower( trim( preg_replace( '/\s+/', ' ', $p ) ) );
		if ( '' !== $p ) {
			$out[ $p ] = true;
		}
	}
	return array_keys( $out );
}

/** Everything understand.js needs, for the staff workspace. */
function cabwa_understand_data(): array {
	$topics = array();
	$terms  = get_terms( array( 'taxonomy' => 'cabwa_area', 'hide_empty' => false ) );
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$topics[ $t->slug ] = cabwa_term_phrases( $t );
	}
	return array(
		'topics'        => $topics,
		'facts'         => cabwa_fact_phrases(),
		'ages'          => cabwa_age_phrases(),
		'ageBands'      => cabwa_age_bands(),
		'regionPhrases' => cabwa_region_phrases(),
		'commonPlaces'  => cabwa_place_common_words(),
		'allowedPlaces' => cabwa_place_words_allowed(),
	);
}

/* ---------- wp-admin: "Everyday words" on each legal area and topic ---------- */

add_action(
	'cabwa_area_edit_form_fields',
	static function ( WP_Term $term ): void {
		$saved = get_term_meta( $term->term_id, 'cabwa_phrases', true );
		$value = is_string( $saved ) && '' !== trim( $saved ) ? $saved : implode( "\n", cabwa_default_phrases()[ $term->slug ] ?? array() );
		?>
		<tr class="form-field">
			<th scope="row"><label for="cabwa-phrases">Everyday words</label></th>
			<td>
				<textarea name="cabwa_phrases" id="cabwa-phrases" rows="12" style="font-family:inherit"><?php echo esc_textarea( $value ); ?></textarea>
				<p class="description">One per line, e.g. "kicked out". Used by the workspace search. Clear to go back to the built-in list.</p>
			</td>
		</tr>
		<?php
	}
);

add_action(
	'cabwa_area_add_form_fields',
	static function (): void {
		?>
		<div class="form-field">
			<label for="cabwa-phrases">Everyday words</label>
			<textarea name="cabwa_phrases" id="cabwa-phrases" rows="6"></textarea>
			<p>One per line, e.g. "kicked out". Used by the workspace search.</p>
		</div>
		<?php
	}
);

/** Saves the box. WordPress has already checked the nonce and edit_terms. */
function cabwa_save_term_phrases( int $term_id ): void {
	if ( ! isset( $_POST['cabwa_phrases'] ) || ! current_user_can( 'edit_term', $term_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$term     = get_term( $term_id, 'cabwa_area' );
	$list     = cabwa_split_phrases( sanitize_textarea_field( wp_unslash( $_POST['cabwa_phrases'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$defaults = $term instanceof WP_Term ? ( cabwa_default_phrases()[ $term->slug ] ?? array() ) : array();
	if ( ! $list || $list === $defaults ) {
		delete_term_meta( $term_id, 'cabwa_phrases' );
	} else {
		update_term_meta( $term_id, 'cabwa_phrases', implode( "\n", $list ) );
	}
}
add_action( 'edited_cabwa_area', 'cabwa_save_term_phrases' );
add_action( 'created_cabwa_area', 'cabwa_save_term_phrases' );
