<?php

namespace Database\Seeders;

use App\Models\Blotter;
use App\Models\Certificate;
use App\Models\Resident;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $residents = collect([
            ['RES-2026-00001','Juan','Dela Cruz','1990-04-15','Male','Purok 4','Zone 1, Mabini Street','09171234567',true,false,false],
            ['RES-2026-00002','Maria','Clara','1987-09-20','Female','Purok 2','Rizal Avenue','09181234567',true,false,false],
            ['RES-2026-00003','Elena','Rodriguez','1955-02-08','Female','Purok 1','Bonifacio Street','09191234567',true,true,false],
            ['RES-2026-00004','Ricardo','Gomez','1978-11-11','Male','Purok 7','Sampaguita Road','09201234567',false,false,true],
            ['RES-2026-00005','Ana','Santos','2001-07-03','Female','Purok 3','Mabuhay Lane','09211234567',true,false,false],
        ])->map(fn ($r) => Resident::create(['resident_no'=>$r[0],'first_name'=>$r[1],'last_name'=>$r[2],'birth_date'=>$r[3],'sex'=>$r[4],'civil_status'=>'Single','purok'=>$r[5],'address'=>$r[6],'contact_number'=>$r[7],'occupation'=>'Community Member','is_voter'=>$r[8],'is_senior'=>$r[9],'is_pwd'=>$r[10],'status'=>'Active']));

        Blotter::create(['case_no'=>'BLT-2026-0001','incident_date'=>today()->subDays(3),'complainant'=>'Pedro Ramos','respondent'=>'Luis Mendoza','incident_type'=>'Noise Complaint','location'=>'Purok 2','details'=>'Repeated excessive noise reported during quiet hours.','priority'=>'Medium','status'=>'Mediation','hearing_date'=>today()->addDays(4)]);
        Blotter::create(['case_no'=>'BLT-2026-0002','incident_date'=>today()->subDay(),'complainant'=>'Rosa Lim','respondent'=>'Marco Diaz','incident_type'=>'Property Dispute','location'=>'Purok 5','details'=>'Boundary disagreement between adjoining residential lots.','priority'=>'High','status'=>'Filed']);
        Certificate::create(['control_no'=>'CERT-2026-00001','resident_id'=>$residents[0]->id,'type'=>'Barangay Clearance','purpose'=>'Employment','amount'=>50,'status'=>'Released','requested_at'=>today()->subDay(),'released_at'=>today()]);
        Certificate::create(['control_no'=>'CERT-2026-00002','resident_id'=>$residents[1]->id,'type'=>'Certificate of Residency','purpose'=>'Bank requirement','amount'=>50,'status'=>'Pending','requested_at'=>today()]);
    }
}
