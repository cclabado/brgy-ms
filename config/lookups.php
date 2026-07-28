<?php

return [
    'resident.sex' => ['label' => 'Resident · Sex', 'module' => 'Residents', 'system' => true, 'options' => ['Male', 'Female']],
    'resident.civil_status' => ['label' => 'Resident · Civil Status', 'module' => 'Residents', 'options' => ['Single', 'Married', 'Widowed', 'Separated']],
    'resident.status' => ['label' => 'Resident · Record Status', 'module' => 'Residents', 'system' => true, 'options' => ['Active', 'Inactive']],
    'resident.relationship' => ['label' => 'Resident · Household Relationship', 'module' => 'Residents', 'system' => true, 'options' => ['Head', 'Spouse', 'Child', 'Parent', 'Sibling', 'Relative', 'Boarder', 'Member']],
    'location.purok' => ['label' => 'Location · Purok', 'module' => 'Shared', 'options' => ['Purok 1', 'Purok 2', 'Purok 3', 'Purok 4', 'Purok 5', 'Purok 6', 'Purok 7']],

    'household.housing_type' => ['label' => 'Household · Housing Type', 'module' => 'Households', 'options' => ['House', 'Apartment', 'Duplex', 'Condominium', 'Makeshift / Informal']],
    'household.tenure_status' => ['label' => 'Household · Tenure Status', 'module' => 'Households', 'options' => ['Owned', 'Rented', 'Rent-free', 'Shared', 'Informal Settler']],
    'household.water_source' => ['label' => 'Household · Water Source', 'module' => 'Households', 'options' => ['Level III / Piped', 'Level II / Communal Faucet', 'Level I / Well', 'Delivered / Refilling', 'Other']],
    'household.toilet_facility' => ['label' => 'Household · Toilet Facility', 'module' => 'Households', 'options' => ['Water-sealed', 'Pit latrine', 'Shared facility', 'No facility', 'Other']],
    'household.status' => ['label' => 'Household · Status', 'module' => 'Households', 'system' => true, 'options' => ['Active', 'Inactive']],

    'official.position' => ['label' => 'Officials · Position', 'module' => 'Officials', 'options' => ['Punong Barangay', 'Barangay Kagawad', 'SK Chairperson', 'Barangay Secretary', 'Barangay Treasurer', 'Barangay Administrator', 'Barangay Tanod Chief', 'BHW Coordinator', 'Other']],
    'official.committee' => ['label' => 'Officials · Committee', 'module' => 'Officials', 'options' => ['Peace and Order', 'Health and Sanitation', 'Education', 'Infrastructure', 'Agriculture', 'Women and Family', 'Youth and Sports', 'Environment', 'Finance and Appropriations']],
    'official.status' => ['label' => 'Officials · Status', 'module' => 'Officials', 'system' => true, 'options' => ['Active', 'Inactive', 'Suspended', 'Term Ended']],

    'blotter.incident_type' => ['label' => 'Blotter · Incident Type', 'module' => 'Blotter', 'options' => ['Noise Complaint', 'Property Dispute', 'Physical Injury', 'Threats', 'Harassment', 'Theft', 'Trespassing', 'Family Dispute', 'Other']],
    'blotter.priority' => ['label' => 'Blotter · Priority', 'module' => 'Blotter', 'system' => true, 'options' => ['Low', 'Medium', 'High']],
    'blotter.status' => ['label' => 'Blotter · Status', 'module' => 'Blotter', 'system' => true, 'options' => ['Filed', 'Mediation', 'Resolved', 'Referred']],

    'incident.type' => ['label' => 'Incident · Type', 'module' => 'Incident Reports', 'options' => ['Public Safety', 'Accident', 'Fire', 'Medical Emergency', 'Natural Disaster', 'Infrastructure', 'Environmental', 'Missing Person', 'Animal Incident', 'Other']],
    'incident.severity' => ['label' => 'Incident · Severity', 'module' => 'Incident Reports', 'system' => true, 'options' => ['Low', 'Medium', 'High', 'Critical']],
    'incident.status' => ['label' => 'Incident · Status', 'module' => 'Incident Reports', 'system' => true, 'options' => ['Reported', 'Under Review', 'Responding', 'Resolved', 'Closed']],

    'complaint.category' => ['label' => 'Complaint · Category', 'module' => 'Complaints', 'options' => ['Community Disturbance', 'Neighbor Dispute', 'Property Dispute', 'Family Concern', 'Harassment', 'Noise Complaint', 'Sanitation', 'Animal Concern', 'Public Nuisance', 'Other']],
    'complaint.channel' => ['label' => 'Complaint · Intake Channel', 'module' => 'Complaints', 'options' => ['Walk-in', 'Phone', 'Online', 'Referral']],
    'complaint.priority' => ['label' => 'Complaint · Priority', 'module' => 'Complaints', 'system' => true, 'options' => ['Low', 'Medium', 'High']],
    'complaint.status' => ['label' => 'Complaint · Status', 'module' => 'Complaints', 'system' => true, 'options' => ['Received', 'For Assessment', 'Scheduled', 'Mediated', 'Endorsed', 'Resolved', 'Dismissed']],

    'document.clearance_type' => ['label' => 'Documents · Clearance Type', 'module' => 'Clearances', 'priced' => true, 'default_prices' => ['Barangay Clearance' => 50, 'Business Clearance' => 100], 'options' => ['Barangay Clearance', 'Business Clearance']],
    'document.certificate_type' => ['label' => 'Documents · Certificate Type', 'module' => 'Certificates', 'priced' => true, 'default_prices' => ['Certificate of Residency' => 50, 'Certificate of Indigency' => 0, 'Certificate of Good Moral Character' => 50, 'Certificate of No Income' => 0, 'Certificate of Solo Parent' => 0], 'options' => ['Certificate of Residency', 'Certificate of Indigency', 'Certificate of Good Moral Character', 'Certificate of No Income', 'Certificate of Solo Parent']],
    'document.status' => ['label' => 'Documents · Request Status', 'module' => 'Documents', 'system' => true, 'options' => ['Pending', 'Approved', 'Released', 'Cancelled']],

    'permit.business_type' => ['label' => 'Business Permit · Business Type', 'module' => 'Business Permits', 'priced' => true, 'default_prices' => ['Retail' => 500, 'Food and Beverage' => 500, 'Professional Services' => 500, 'Manufacturing' => 500, 'Construction' => 500, 'Transport' => 500, 'Agriculture' => 500, 'Online Business' => 500, 'Other' => 500], 'options' => ['Retail', 'Food and Beverage', 'Professional Services', 'Manufacturing', 'Construction', 'Transport', 'Agriculture', 'Online Business', 'Other']],
    'permit.status' => ['label' => 'Business Permit · Status', 'module' => 'Business Permits', 'system' => true, 'options' => ['Pending', 'For Inspection', 'Approved', 'Released', 'Rejected', 'Expired']],
    'permit.payment_status' => ['label' => 'Business Permit · Payment Status', 'module' => 'Business Permits', 'system' => true, 'options' => ['Unpaid', 'Paid', 'Waived']],

    'treasury.payment_method' => ['label' => 'Treasury · Payment Method', 'module' => 'Treasury', 'options' => ['Cash', 'GCash', 'Bank Transfer']],
    'treasury.fee_type' => ['label' => 'Treasury · Fee Type', 'module' => 'Treasury', 'priced' => true, 'default_prices' => ['Certificate Fee' => 50, 'Clearance Fee' => 50, 'Business Permit Fee' => 500, 'Document Fee' => 50, 'Other Barangay Service' => 0], 'options' => ['Certificate Fee', 'Clearance Fee', 'Business Permit Fee', 'Document Fee', 'Other Barangay Service']],

    'health.blood_type' => ['label' => 'Health · Blood Type', 'module' => 'Health & Nutrition', 'options' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown']],
    'health.pregnancy_status' => ['label' => 'Health · Pregnancy Status', 'module' => 'Health & Nutrition', 'options' => ['Not Applicable', 'Not Pregnant', 'Pregnant', 'Postpartum']],
    'health.immunization_status' => ['label' => 'Health · Immunization Status', 'module' => 'Health & Nutrition', 'options' => ['Complete', 'Incomplete', 'In Progress', 'Unknown']],
    'health.nutrition_classification' => ['label' => 'Health · Nutrition Classification', 'module' => 'Health & Nutrition', 'options' => ['Normal', 'Underweight', 'Overweight', 'At Risk']],
];
