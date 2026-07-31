<?php

namespace Tests\Feature;

use App\Models\Certificate;
use App\Livewire\GlobalSearch;
use App\Livewire\Complaints;
use App\Livewire\Certificates;
use App\Livewire\Clearances;
use App\Livewire\BusinessPermits;
use App\Livewire\AccessControl;
use App\Livewire\Officials;
use App\Livewire\DropdownLibraries;
use App\Livewire\Treasury;
use App\Livewire\Analytics;
use App\Livewire\Households;
use App\Livewire\IncidentReports;
use App\Livewire\Residents;
use App\Livewire\Profile;
use App\Livewire\HealthRecords;
use App\Models\Household;
use App\Models\Complaint;
use App\Models\BusinessPermit;
use App\Models\BarangayOfficial;
use App\Models\LookupOption;
use App\Models\IncidentReport;
use App\Models\Resident;
use App\Models\User;
use App\Models\HealthProfile;
use App\Models\NutritionRecord;
use App\Models\FeeCollection;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Spatie\Activitylog\Models\Activity;
use Livewire\Livewire;

class SecurityAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();
    }

    public function test_captain_has_full_module_access(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $this->actingAs($captain);
        foreach (['/','/residents','/households','/officials','/blotters','/incident-reports','/complaints','/clearances','/certificates','/business-permits','/treasury','/health-records','/analytics','/audit-log','/access-control'] as $uri) $this->get($uri)->assertOk();
        $this->get('/dropdown-libraries')->assertForbidden();
        $this->get('/')->assertSee($captain->email)->assertSee('Sign out')->assertSee('Governance Command Center');
    }

    public function test_admin_account_has_unrestricted_module_access(): void
    {
        $admin=User::where('email','admin@barangay.local')->firstOrFail();
        $this->assertTrue($admin->hasRole('Admin'));
        $this->assertTrue(Hash::check(env('BMS_ADMIN_PASSWORD','Admin@BMS2026!'),$admin->password));

        foreach (collect(config('rbac.modules'))->flatMap(fn(array $module) => $module['permissions'])->unique() as $permission) {
            $this->assertTrue($admin->can($permission),"Admin is missing {$permission}");
        }

        $this->actingAs($admin);
        foreach (['/','/residents','/households','/officials','/blotters','/incident-reports','/complaints','/clearances','/certificates','/business-permits','/treasury','/health-records','/analytics','/audit-log','/access-control','/dropdown-libraries'] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->get('/')->assertSee('Administrative Command Center')->assertSee('Libraries & Fees', false);
    }

    public function test_admin_can_add_dropdown_choice_without_code_changes(): void
    {
        $admin=User::where('email','admin@barangay.local')->firstOrFail();

        Livewire::actingAs($admin)->test(DropdownLibraries::class)
            ->assertSeeHtml("selectGroup('resident.civil_status')")
            ->assertSeeHtml("selectGroup('health.nutrition_classification')");

        Livewire::actingAs($admin)->test(DropdownLibraries::class)
            ->call('selectGroup','resident.civil_status')
            ->call('create')
            ->set('form.label','Civil Union')
            ->set('form.sort_order',50)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('lookup_options',['group_key'=>'resident.civil_status','value'=>'Civil Union','is_active'=>true]);

        Livewire::actingAs($admin)->test(Residents::class)
            ->call('create')
            ->set('form.first_name','Library')
            ->set('form.last_name','Configured')
            ->set('form.birth_date','1990-01-01')
            ->set('form.civil_status','Civil Union')
            ->set('form.address','Purok Library Address')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('residents',['first_name'=>'Library','last_name'=>'Configured','civil_status'=>'Civil Union']);

        $required=LookupOption::where('group_key','resident.status')->where('value','Active')->firstOrFail();
        Livewire::actingAs($admin)->test(DropdownLibraries::class)
            ->call('selectGroup','resident.status')
            ->call('toggle',$required->id);
        $this->assertTrue($required->fresh()->is_active);

        $certificateType=LookupOption::where('group_key','document.certificate_type')->where('value','Certificate of Residency')->firstOrFail();
        Livewire::actingAs($admin)->test(DropdownLibraries::class)
            ->call('selectGroup','document.certificate_type')
            ->call('edit',$certificateType->id)
            ->set('form.price',125)
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($admin)->test(Certificates::class)
            ->call('create','Certificate of Residency')
            ->assertSet('form.amount',125.0);

        foreach (config('lookups') as $groupKey => $definition) {
            if ($definition['priced'] ?? false) {
                $this->assertSame(0, LookupOption::where('group_key',$groupKey)->whereNull('price')->count(), "{$groupKey} has an option without a price");
            }
        }
    }

    public function test_global_search_returns_only_permitted_records(): void
    {
        Resident::create(['resident_no'=>'NAV-001','first_name'=>'Navbar','last_name'=>'Searchable','birth_date'=>'1991-02-03','sex'=>'Female','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Test Address','contact_number'=>'09170000000','is_voter'=>false,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);

        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $captainResults=Livewire::actingAs($captain)->test(GlobalSearch::class)->set('query','Navbar')->get('results');
        $this->assertTrue($captainResults->contains(fn (array $result) => $result['title'] === 'Navbar Searchable' && $result['type'] === 'Resident'));

        $treasurer=User::where('email','treasurer@barangay.local')->firstOrFail();
        $treasurerResults=Livewire::actingAs($treasurer)->test(GlobalSearch::class)->set('query','Navbar')->get('results');
        $this->assertFalse($treasurerResults->contains(fn (array $result) => $result['title'] === 'Navbar Searchable'));
    }

    public function test_user_can_logout_from_profile_menu(): void
    {
        $this->actingAs(User::where('email','captain@barangay.local')->firstOrFail())
            ->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_manage_account_profile_and_change_password(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $this->actingAs($captain)->get('/profile')->assertOk()->assertSee('My Profile');

        Livewire::actingAs($captain)->test(Profile::class)
            ->set('profile.name','Captain Profile')
            ->set('profile.employee_no','EMP-001')
            ->set('profile.job_title','Punong Barangay')
            ->set('profile.contact_number','09171234567')
            ->set('profile.address','Barangay Hall Compound')
            ->call('saveProfile')
            ->assertHasNoErrors();

        $captain->refresh();
        $this->assertSame('Captain Profile',$captain->name);
        $this->assertSame('09171234567',$captain->contact_number);
        $this->assertNotSame('09171234567',DB::table('users')->find($captain->id)->contact_number);

        Livewire::actingAs($captain)->test(Profile::class)
            ->set('passwordForm.current_password',env('BMS_DEFAULT_PASSWORD','ChangeMe123!'))
            ->set('passwordForm.password','NewSecure@123')
            ->set('passwordForm.password_confirmation','NewSecure@123')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NewSecure@123',$captain->fresh()->password));
        $this->assertDatabaseHas('activity_log',['log_name'=>'account','subject_type'=>User::class,'subject_id'=>$captain->id]);
    }

    public function test_household_and_resident_membership_stay_synchronized(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $resident=Resident::create(['resident_no'=>'HH-RES-001','first_name'=>'Household','last_name'=>'Head','birth_date'=>'1980-03-10','sex'=>'Male','civil_status'=>'Married','purok'=>'Purok 2','address'=>'Family Street','contact_number'=>'09171234567','is_voter'=>true,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);

        Livewire::actingAs($captain)->test(Households::class)
            ->call('create')
            ->set('form.address','Family Street')
            ->call('save')
            ->assertHasNoErrors();

        $household=Household::firstOrFail();

        Livewire::actingAs($captain)->test(Households::class)
            ->call('manageMembers',$household->id)
            ->set('memberResidentId',$resident->id)
            ->set('memberRelationship','Head')
            ->call('addMember')
            ->assertHasNoErrors();

        $this->assertSame($resident->id,$household->fresh()->head_resident_id);
        $this->assertSame($household->id,$resident->fresh()->household_id);
        $this->assertSame('Head',$resident->fresh()->relationship_to_head);

        Livewire::actingAs($captain)->test(Residents::class)
            ->call('edit',$resident->id)
            ->set('form.relationship_to_head','Member')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($household->fresh()->head_resident_id);
        $this->assertSame('Member',$resident->fresh()->relationship_to_head);
    }

    public function test_official_roster_links_resident_and_encrypts_contact_details(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $resident=Resident::create(['resident_no'=>'OFF-RES-001','first_name'=>'Maria','last_name'=>'Official','birth_date'=>'1985-05-04','sex'=>'Female','civil_status'=>'Married','purok'=>'Purok 3','address'=>'Government Center','contact_number'=>'09171234567','is_voter'=>true,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);

        Livewire::actingAs($captain)->test(Officials::class)
            ->call('create')
            ->set('form.resident_id',$resident->id)
            ->set('form.full_name',$resident->full_name)
            ->set('form.contact_number',$resident->contact_number)
            ->set('form.position','Barangay Kagawad')
            ->set('form.committee','Health and Sanitation')
            ->call('save')
            ->assertHasNoErrors();

        $official=BarangayOfficial::firstOrFail();
        $this->assertSame($resident->id,$official->resident_id);
        $this->assertSame('Maria Official',$official->full_name);
        $this->assertSame('09171234567',$official->contact_number);
        $this->assertNotSame('09171234567',DB::table('barangay_officials')->find($official->id)->contact_number);

        Livewire::actingAs($captain)->test(Officials::class)
            ->call('edit',$official->id)
            ->set('form.term_end',$official->term_start->subDay()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors('form.term_end');
    }

    public function test_treasurer_is_confined_to_treasury(): void
    {
        $this->actingAs(User::where('email','treasurer@barangay.local')->firstOrFail());
        $this->get('/')->assertOk()->assertSee('Treasury Collection Workspace');$this->get('/treasury')->assertOk();$this->get('/analytics')->assertOk()->assertSee('Collection performance')->assertDontSee('Population and households');$this->get('/residents')->assertForbidden();$this->get('/households')->assertForbidden();$this->get('/officials')->assertForbidden();$this->get('/incident-reports')->assertForbidden();$this->get('/complaints')->assertForbidden();$this->get('/clearances')->assertForbidden();$this->get('/business-permits')->assertForbidden();$this->get('/health-records')->assertForbidden();$this->get('/certificates')->assertForbidden();$this->get('/access-control')->assertForbidden();$this->get('/dropdown-libraries')->assertForbidden();
    }

    public function test_secretary_has_operational_access_without_role_administration(): void
    {
        $secretary=User::where('email','secretary@barangay.local')->firstOrFail();
        $this->actingAs($secretary);
        foreach (['/','/residents','/households','/officials','/blotters','/incident-reports','/complaints','/clearances','/certificates','/business-permits','/treasury','/health-records','/analytics','/audit-log'] as $uri) $this->get($uri)->assertOk();
        $this->get('/')->assertSee('Records and Service Desk');
        $this->get('/access-control')->assertForbidden();
        $this->get('/dropdown-libraries')->assertForbidden();
        $this->assertFalse($secretary->can('roles.manage'));
    }

    public function test_captain_can_change_staff_role_and_permissions_update_immediately(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $bhw=User::where('email','bhw@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(AccessControl::class)
            ->set("roleSelections.{$bhw->id}",'Treasurer')
            ->call('saveRole',$bhw->id)
            ->assertHasNoErrors();

        $bhw->refresh();
        $this->assertTrue($bhw->hasRole('Treasurer'));
        $this->assertTrue($bhw->can('treasury.manage'));
        $this->assertFalse($bhw->can('health.view'));
        $this->assertDatabaseHas('activity_log',['log_name'=>'access-control','subject_type'=>User::class,'subject_id'=>$bhw->id]);
    }

    public function test_only_admin_can_change_and_reset_role_module_access(): void
    {
        $admin=User::where('email','admin@barangay.local')->firstOrFail();
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $treasurer=User::where('email','treasurer@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(AccessControl::class)
            ->call('saveRoleAccess','Treasurer')
            ->assertForbidden();

        $component=Livewire::actingAs($admin)->test(AccessControl::class);
        foreach (array_keys(config('rbac.modules')) as $moduleKey) {
            $component->set("accessSelections.Treasurer.{$moduleKey}",'none');
        }
        $component
            ->set('accessSelections.Treasurer.dashboard','view')
            ->set('accessSelections.Treasurer.residents','view')
            ->call('saveRoleAccess','Treasurer')
            ->assertHasNoErrors();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $treasurer->refresh();
        $this->assertTrue($treasurer->can('dashboard.view'));
        $this->assertTrue($treasurer->can('residents.view'));
        $this->assertFalse($treasurer->can('residents.manage'));
        $this->assertFalse($treasurer->can('treasury.view'));

        Livewire::actingAs($admin)->test(AccessControl::class)
            ->call('resetRoleAccess','Treasurer')
            ->assertHasNoErrors();

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        $treasurer->refresh();
        $this->assertTrue($treasurer->can('treasury.view'));
        $this->assertTrue($treasurer->can('treasury.manage'));
        $this->assertFalse($treasurer->can('residents.view'));
        $this->assertDatabaseHas('activity_log',['log_name'=>'access-control','description'=>'Role module access updated']);
        $this->assertDatabaseHas('activity_log',['log_name'=>'access-control','description'=>'Role module access reset']);
    }

    public function test_analytics_is_role_scoped_and_exports_only_aggregated_reports(): void
    {
        $admin=User::where('email','admin@barangay.local')->firstOrFail();
        $secretary=User::where('email','secretary@barangay.local')->firstOrFail();
        $treasurer=User::where('email','treasurer@barangay.local')->firstOrFail();

        Livewire::actingAs($admin)->test(Analytics::class)
            ->assertSee('Population and households')
            ->assertSee('Cases and resolution')
            ->assertSee('Collection performance')
            ->assertSee('Health and nutrition')
            ->assertSee('Data-quality checks')
            ->set('period','custom')
            ->set('dateFrom',today()->startOfYear()->format('Y-m-d'))
            ->set('dateTo',today()->endOfYear()->format('Y-m-d'))
            ->assertHasNoErrors();

        Livewire::actingAs($secretary)->test(Analytics::class)
            ->assertSee('Population and households')
            ->assertSee('Cases and resolution')
            ->assertSee('Documents and permits')
            ->assertDontSee('Collection performance')
            ->assertDontSee('Health and nutrition')
            ->assertDontSee('Data-quality checks');

        $query=['from'=>today()->startOfYear()->format('Y-m-d'),'to'=>today()->endOfYear()->format('Y-m-d')];
        $csv=$this->actingAs($treasurer)->get(route('analytics.csv',$query))->assertOk()->assertDownload();
        $this->assertStringContainsString('Aggregated Analytics Report',$csv->streamedContent());
        $this->assertStringNotContainsString('Juan Dela Cruz',$csv->streamedContent());
        $this->actingAs($treasurer)->get(route('analytics.pdf',$query))->assertOk()->assertDownload()->assertHeader('content-type','application/pdf');
        $this->assertDatabaseHas('activity_log',['log_name'=>'analytics','description'=>'Analytics report exported']);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($attempt=0; $attempt<5; $attempt++) {
            Livewire::test(\App\Livewire\Login::class)
                ->set('email','captain@barangay.local')
                ->set('password','wrong-password')
                ->call('authenticate')
                ->assertHasErrors('email');
        }

        Livewire::test(\App\Livewire\Login::class)
            ->set('email','captain@barangay.local')
            ->set('password','wrong-password')
            ->call('authenticate')
            ->assertSee('Too many sign-in attempts');
    }

    public function test_incident_reports_encrypt_contact_and_require_resolution_when_closed(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(IncidentReports::class)
            ->call('create')
            ->set('form.reporter_name','Safety Reporter')
            ->set('form.reporter_contact','09171234567')
            ->set('form.location','Purok 3 Covered Court')
            ->set('form.description','A public safety incident requiring barangay response.')
            ->call('save')
            ->assertHasNoErrors();

        $incident=IncidentReport::firstOrFail();
        $this->assertNotSame('09171234567',DB::table('incident_reports')->find($incident->id)->reporter_contact);
        $this->assertSame('09171234567',$incident->reporter_contact);

        Livewire::actingAs($captain)->test(IncidentReports::class)
            ->call('edit',$incident->id)
            ->set('form.status','Resolved')
            ->call('save')
            ->assertHasErrors('form.resolution')
            ->set('form.resolution','Response completed and the area was declared safe.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull($incident->fresh()->resolved_at);
    }

    public function test_complaint_contact_is_encrypted_and_endorsement_creates_blotter(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(Complaints::class)
            ->call('create')
            ->set('form.complainant_name','Concerned Resident')
            ->set('form.complainant_contact','09181234567')
            ->set('form.respondent_name','Reported Neighbor')
            ->set('form.location','Purok 4 Community Area')
            ->set('form.narrative','Repeated disturbance was reported during designated quiet hours.')
            ->call('save')
            ->assertHasNoErrors();

        $complaint=Complaint::firstOrFail();
        $this->assertNotSame('09181234567',DB::table('complaints')->find($complaint->id)->complainant_contact);
        $this->assertSame('09181234567',$complaint->complainant_contact);

        Livewire::actingAs($captain)->test(Complaints::class)
            ->call('endorseToBlotter',$complaint->id);

        $complaint->refresh();
        $this->assertSame('Endorsed',$complaint->status);
        $this->assertNotNull($complaint->blotter_id);
        $this->assertSame('Concerned Resident',$complaint->blotter->complainant);
        $this->assertSame('Reported Neighbor',$complaint->blotter->respondent);
    }

    public function test_bhw_is_confined_to_health_records(): void
    {
        $this->actingAs(User::where('email','bhw@barangay.local')->firstOrFail());
        $this->get('/')->assertOk()->assertSee('Health and Nutrition Workspace');$this->get('/health-records')->assertOk();$this->get('/analytics')->assertOk()->assertSee('Health and nutrition')->assertDontSee('Collection performance');$this->get('/treasury')->assertForbidden();$this->get('/residents')->assertForbidden();
    }

    public function test_bhw_can_manage_encrypted_health_profile_and_nutrition_history(): void
    {
        $bhw=User::where('email','bhw@barangay.local')->firstOrFail();
        $resident=Resident::create(['resident_no'=>'HLT-001','first_name'=>'Healthy','last_name'=>'Resident','birth_date'=>'1995-05-10','sex'=>'Female','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Health Street','contact_number'=>null,'is_voter'=>false,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);

        $component=Livewire::actingAs($bhw)->test(HealthRecords::class)
            ->call('selectResident',$resident->id)
            ->set('profile.last_checkup_at',today()->addDay()->format('Y-m-d'))
            ->call('saveProfile')
            ->assertHasErrors('profile.last_checkup_at')
            ->set('profile.last_checkup_at',today()->format('Y-m-d'))
            ->set('profile.blood_type','O+')
            ->set('profile.immunization_status','Complete')
            ->call('saveProfile')
            ->assertHasNoErrors()
            ->set('nutrition.weight_kg',70)
            ->set('nutrition.height_cm',175)
            ->set('nutrition.classification','Normal')
            ->set('nutrition.notes','Routine monthly monitoring')
            ->call('addNutrition')
            ->assertHasNoErrors();

        $profile=HealthProfile::where('resident_id',$resident->id)->firstOrFail();
        $nutrition=NutritionRecord::where('resident_id',$resident->id)->firstOrFail();
        $this->assertSame('O+',$profile->blood_type);
        $this->assertSame(22.86,(float)$nutrition->bmi);
        $this->assertSame('Normal',$nutrition->classification);
        $this->assertNotSame('O+',DB::table('health_profiles')->find($profile->id)->blood_type);
        $this->assertNotSame('Normal',DB::table('nutrition_records')->find($nutrition->id)->classification);
    }

    public function test_sensitive_resident_fields_are_encrypted_at_rest(): void
    {
        $resident=Resident::create(['resident_no'=>'SEC-001','first_name'=>'Privacy','last_name'=>'Test','birth_date'=>'1991-02-03','sex'=>'Female','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Test Address','contact_number'=>'09170000000','is_voter'=>false,'is_senior'=>true,'is_pwd'=>false,'status'=>'Active']);
        $raw=DB::table('residents')->find($resident->id);
        $this->assertNotSame('1991-02-03',$raw->birth_date);$this->assertNotSame('09170000000',$raw->contact_number);$this->assertNotSame('1',(string)$raw->is_senior);
        $resident->refresh();$this->assertSame('1991-02-03',$resident->birth_date->format('Y-m-d'));$this->assertSame('09170000000',$resident->contact_number);$this->assertTrue($resident->is_senior);
        $auditPayload=Activity::where('subject_type',Resident::class)->where('subject_id',$resident->id)->latest()->firstOrFail()->properties->toJson();
        $this->assertStringNotContainsString('09170000000',$auditPayload);$this->assertStringNotContainsString('1991-02-03',$auditPayload);
    }

    public function test_clearances_and_certificates_are_stored_in_separate_queues(): void
    {
        $resident=Resident::create(['resident_no'=>'DOC-001','first_name'=>'Separate','last_name'=>'Queues','birth_date'=>'1991-02-03','sex'=>'Female','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Document Street','contact_number'=>null,'is_voter'=>false,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);
        $captain=User::where('email','captain@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(Clearances::class)
            ->call('create','Barangay Clearance')
            ->set('form.resident_id',$resident->id)
            ->set('form.purpose','Employment')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::actingAs($captain)->test(Certificates::class)
            ->call('create','Certificate of Residency')
            ->set('form.resident_id',$resident->id)
            ->set('form.purpose','School requirement')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1,Certificate::where('document_category','Clearance')->count());
        $this->assertSame(1,Certificate::where('document_category','Certificate')->count());
        $this->assertSame('Barangay Clearance',Certificate::where('document_category','Clearance')->firstOrFail()->type);
        $this->assertSame('Certificate of Residency',Certificate::where('document_category','Certificate')->firstOrFail()->type);
    }

    public function test_business_permit_requires_treasury_payment_before_release(): void
    {
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $treasurer=User::where('email','treasurer@barangay.local')->firstOrFail();

        Livewire::actingAs($captain)->test(BusinessPermits::class)
            ->call('create')
            ->set('form.owner_name','Local Business Owner')
            ->set('form.owner_contact','09191234567')
            ->set('form.business_name','Barangay Community Store')
            ->set('form.business_address','Purok 2 Market Road')
            ->call('save')
            ->assertHasNoErrors();

        $permit=BusinessPermit::firstOrFail();
        $this->assertNotSame('09191234567',DB::table('business_permits')->find($permit->id)->owner_contact);

        Livewire::actingAs($captain)->test(BusinessPermits::class)
            ->call('edit',$permit->id)
            ->set('form.status','Released')
            ->set('form.inspection_date',today()->format('Y-m-d'))
            ->set('form.valid_from',today()->format('Y-m-d'))
            ->set('form.valid_until',today()->addYear()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors('form.status');

        Livewire::actingAs($treasurer)->test(Treasury::class)
            ->call('create')
            ->set('form.business_permit_id',$permit->id)
            ->set('form.payer_name',$permit->owner_name)
            ->set('form.fee_type','Business Permit Fee')
            ->set('form.amount',$permit->fee_amount)
            ->call('save')
            ->assertHasNoErrors();

        $permit->refresh();
        $this->assertSame('Paid',$permit->payment_status);
        $this->assertNotNull($permit->official_receipt_no);

        Livewire::actingAs($captain)->test(BusinessPermits::class)
            ->call('edit',$permit->id)
            ->set('form.status','Released')
            ->set('form.inspection_date',today()->format('Y-m-d'))
            ->set('form.valid_from',today()->format('Y-m-d'))
            ->set('form.valid_until',today()->addYear()->format('Y-m-d'))
            ->call('save')
            ->assertHasNoErrors();

        $permit->refresh();
        $this->assertSame('Released',$permit->status);
        $this->actingAs($captain)->get(route('business-permits.pdf',$permit))->assertOk()->assertHeader('content-type','application/pdf');
        auth()->logout();
        $this->get(route('business-permits.verify',$permit->verification_token))->assertOk()->assertSee('Authentic Permit');
    }

    public function test_treasury_uses_authoritative_charges_and_preserves_receipt_identity(): void
    {
        $treasurer=User::where('email','treasurer@barangay.local')->firstOrFail();
        $resident=Resident::create(['resident_no'=>'TREAS-001','first_name'=>'Maria','last_name'=>'Santos','birth_date'=>'1992-04-15','sex'=>'Female','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Treasury Test Address','contact_number'=>'09171234567','is_voter'=>true,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);
        $certificate=Certificate::create(['control_no'=>'CERT-TREAS-001','resident_id'=>$resident->id,'type'=>'Barangay Clearance','document_category'=>'Clearance','purpose'=>'Employment','amount'=>75,'status'=>'Approved','requested_at'=>today()]);

        Livewire::actingAs($treasurer)->test(Treasury::class)
            ->call('payDocument',$certificate->id)
            ->assertSet('paymentSource','document')
            ->assertSet('form.payer_name','Maria Santos')
            ->assertSet('form.amount','75.00')
            ->set('form.payer_name','Forged Payer')
            ->set('form.fee_type','Forged Fee')
            ->set('form.amount',9999)
            ->call('save')
            ->assertHasNoErrors();

        $receipt=FeeCollection::firstOrFail();
        $originalReceiptNo=$receipt->receipt_no;
        $this->assertSame('Maria Santos',$receipt->payer_name);
        $this->assertSame('Clearance Fee',$receipt->fee_type);
        $this->assertSame('75.00',$receipt->amount);
        $this->assertSame($treasurer->id,$receipt->collected_by);

        Livewire::actingAs($treasurer)->test(Treasury::class)
            ->call('edit',$receipt->id)
            ->set('form.receipt_no','OR-FORGED')
            ->set('form.payer_name','Changed Payer')
            ->set('form.fee_type','Changed Fee')
            ->set('form.amount',1)
            ->set('form.payment_method','GCash')
            ->set('form.notes','Verified electronic payment reference.')
            ->call('save')
            ->assertHasNoErrors()
            ->call('viewReceipt',$receipt->id)
            ->assertSet('viewingId',$receipt->id);

        $receipt->refresh();
        $this->assertSame($originalReceiptNo,$receipt->receipt_no);
        $this->assertSame('Maria Santos',$receipt->payer_name);
        $this->assertSame('Clearance Fee',$receipt->fee_type);
        $this->assertSame('75.00',$receipt->amount);
        $this->assertSame('GCash',$receipt->payment_method);
        $this->assertSame('Verified electronic payment reference.',$receipt->notes);

        Livewire::actingAs($treasurer)->test(Treasury::class)
            ->call('create')
            ->set('form.payer_name','Future Collection')
            ->set('form.collected_at',today()->addDay()->format('Y-m-d'))
            ->call('save')
            ->assertHasErrors('form.collected_at');
    }

    public function test_released_certificate_generates_a_pdf_and_public_verification_page(): void
    {
        $resident=Resident::create(['resident_no'=>'PDF-001','first_name'=>'Juan','last_name'=>'Verifier','birth_date'=>'1991-02-03','sex'=>'Male','civil_status'=>'Single','purok'=>'Purok 1','address'=>'Test Address','contact_number'=>'09170000000','is_voter'=>false,'is_senior'=>false,'is_pwd'=>false,'status'=>'Active']);
        $captain=User::where('email','captain@barangay.local')->firstOrFail();
        $certificate=Certificate::create(['control_no'=>'CERT-PDF-001','resident_id'=>$resident->id,'type'=>'Barangay Clearance','purpose'=>'Employment','amount'=>50,'status'=>'Released','requested_at'=>today(),'released_at'=>today(),'issued_by'=>$captain->id]);
        $this->actingAs($captain)->get(route('certificates.pdf',$certificate))->assertOk()->assertHeader('content-type','application/pdf');
        auth()->logout();$this->get(route('certificates.verify',$certificate->verification_token))->assertOk()->assertSee('Authentic Certificate');
    }
}
