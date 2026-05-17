<?php

namespace Database\Seeders;

use App\Models\ChartAccount;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class ChartAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $loan = [
            ['code' => 1000, 'name_en' => "Assets", 'name_kh' => "Assets", 'account_type_id' => 1, 'group' => null],
            ['code' => 2000, 'name_en' => "Liabilities", 'name_kh' => "Liabilities", 'account_type_id' => 2, 'group' => null],
            ['code' => 3000, 'name_en' => "Equities", 'name_kh' => "Equities", 'account_type_id' => 3, 'group' => null],
            ['code' => 4000, 'name_en' => "Revenue", 'name_kh' => "Revenue", 'account_type_id' => 4, 'group' => null],
            ['code' => 5000, 'name_en' => "Expense", 'name_kh' => "Expense", 'account_type_id' => 5, 'group' => null],

//            ['code' => 1010, 'name_en' => "Current Assets", 'name_kh' => "Current Assets", 'account_type_id' => 1, 'group' => 1000],
//            ['code' => 1020, 'name_en' => "Cash and Cash Equivalents", 'name_kh' => "Cash and Cash Equivalents", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1100, 'name_en' => "Cash On Hand", 'name_kh' => "សាច់ប្រាក់ក្នុងដៃ", 'account_type_id' => 1, 'group' => 1020],
            ['code' => 1200, 'name_en' => "Cash In Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារ", 'account_type_id' => 1, 'group' => 1020],
//            ['code' => 1023, 'name_en' => "Cash in Aclida Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារអេស៊ីលីដា", 'account_type_id' => 1, 'group' => 1022],
//            ['code' => 1024, 'name_en' => "Cash in ABA Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារអេប៊ីអេ", 'account_type_id' => 1, 'group' => 1022],
            ['code' => 1030, 'name_en' => "Petty Cash", 'name_kh' => "សាច់ប្រាក់បន្តិចបន្តួច", 'account_type_id' => 1, 'group' => 1020],

            ['code' => 1301, 'name_en' => "Loan Outstanding", 'name_kh' => "លុយដាក់កម្ចី", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1302, 'name_en' => "Loan Overdue Outstanding", 'name_kh' => "លុយដាក់កម្ចីហួសកំណត់", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1401, 'name_en' => "Inter-branch receivable", 'name_kh' => "គណនេយ្យត្រូវទារពីសាខាផ្សេង", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1402, 'name_en' => "Staff Advance", 'name_kh' => "លុយបុគ្គលិកខ្ចី", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1403, 'name_en' => "Rental Fee Booking", 'name_kh' => "លុយកក់ថ្លៃជួលផ្ទះ", 'account_type_id' => 1, 'group' => 1000],
//            ['code' => 1404, 'name_en' => "Software", 'name_kh' => "ប្រព័ន្ធគ្រប់គ្រងទិន្នន័យ", 'account_type_id' => 1, 'group' => 1000],
            ['code' => 1404, 'name_en' => "Equipment", 'name_kh' => "សំភារៈក្រុមហ៊ុន", 'account_type_id' => 1, 'group' => 1000],

            ['code' => 2001, 'name_en' => "Borrowing Fund", 'name_kh' => "លុយខ្ចីពីគេ", 'account_type_id' => 2, 'group' => 2000],
            ['code' => 2002, 'name_en' => "Inter-branch payable", 'name_kh' => "គណនេយ្យត្រូវសងទៅសាខាផ្សេង", 'account_type_id' => 2, 'group' => 2000],
            ['code' => 2003, 'name_en' => "Customer Deposit", 'name_kh' => "ប្រាក់បង្គរអតិថិជន", 'account_type_id' => 2, 'group' => 2000],
            ['code' => 2004, 'name_en' => "Pension Fund", 'name_kh' => "ប្រាក់សោធន៍បុគ្គលិក", 'account_type_id' => 2, 'group' => 2000],


            ['code' => 3001, 'name_en' => "Owner Equities", 'name_kh' => "ម្ចាស់ក្រុមហ៊ុនដាក់ទុន", 'account_type_id' => 3, 'group' => 3000],
            ['code' => 3002, 'name_en' => "Withdrawal", 'name_kh' => "ម្ចាស់ក្រុមហ៊ុនដកទុន", 'account_type_id' => 3, 'group' => 3000],
            ['code' => 3003, 'name_en' => "Dividend Declared", 'name_kh' => "ចែកភាគលាភ", 'account_type_id' => 3, 'group' => 3000],
            ['code' => 3004, 'name_en' => "Net Income", 'name_kh' => "ប្រាក់ចំនេញរក្សាទុក", 'account_type_id' => 3, 'group' => 3000],
            ['code' => 3005, 'name_en' => "Invester Bonus Withdrawal", 'name_kh' => "ដកដើមទុនលើកទឹកចិត្តម្ចាស់ភាគហ៊ុន", 'account_type_id' => 3, 'group' => 3000],

            ['code' => 4001, 'name_en' => "Interest Income", 'name_kh' => "ចំណូលពីការប្រាក់", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4002, 'name_en' => "Loan Fee", 'name_kh' => "ថ្លៃសេវាឥណទាន", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4003, 'name_en' => "Penalty Income", 'name_kh' => "ចំណូលពីថ្លៃពិន័យ", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4004, 'name_en' => "Loan Guarantee", 'name_kh' => "ចំណូលពីថ្លៃធានា", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4005, 'name_en' => "Other Income", 'name_kh' => "ចំណូលផ្សេងៗ", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4006, 'name_en' => "Staff Insurance", 'name_kh' => "ចំណូលពីថ្លៃធានារ៉ាប់រងបុគ្គលិក", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4007, 'name_en' => "Service Fee from Branch", 'name_kh' => "ចំណូលថ្លៃសេវាពីតាមសាខា", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4008, 'name_en' => "Staff Penalty Income", 'name_kh' => "ចំណូលពីការពិន័យបុគ្គលិក", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4009, 'name_en' => "System Penalty Income", 'name_kh' => "ចំណូលពីការពិន័យខុសក្នុងប្រព័ន្ធ", 'account_type_id' => 4, 'group' => 4000],
            ['code' => 4010, 'name_en' => "Manager Fee Income", 'name_kh' => "ចំណូលប្រាក់ឈ្នួលប្រធានភូមិភាគតាមសាខា", 'account_type_id' => 4, 'group' => 4000],

            ['code' => 5001, 'name_en' => "Salary Expense", 'name_kh' => "ចំណាយប្រាក់ខែបុគ្គលិក", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5002, 'name_en' => "Office Rental fee", 'name_kh' => "ចំណាយថ្លៃជួលការិយាល័យ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5003, 'name_en' => "Utilities Expense", 'name_kh' => "ចំណាយថ្លៃទឹកភ្លើង", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5004, 'name_en' => "Office Supplies Expense", 'name_kh' => "ចំណាយថ្លៃសំភារៈការិយាល័យ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5005, 'name_en' => "Gasoline Expense", 'name_kh' => "ចំណាយថ្លៃសាំង", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5006, 'name_en' => "Phone Card Expense", 'name_kh' => "ចំណាយថ្លៃកាតទូរសព្ទ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5007, 'name_en' => "Meal Expense", 'name_kh' => "ចំណាយអាហារមួយពេលៗ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5008, 'name_en' => "Advertising Expense", 'name_kh' => "ចំណាយលើការផ្សព្វផ្សាយ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5009, 'name_en' => "Other Expense", 'name_kh' => "Other Expense	5	ចំណាយផ្សេងៗ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5010, 'name_en' => "Internet Expense", 'name_kh' => "ចំណាយថ្លៃអ៊ិនធឺណិត", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5011, 'name_en' => "Software and Hosting Expense", 'name_kh' => "ចំណាយថ្លៃកម្មវិធី និងការបង្ហោះលើអនឡាញ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5012, 'name_en' => "Expenses and accommodation of staff", 'name_kh' => "ចំណាយថ្លៃសោហុយ និង ការស្នាក់នៅរបស់បុគ្គលិក", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5013, 'name_en' => "Loan loss Expense", 'name_kh' => "ចំណាយកម្ចីខូច", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5014, 'name_en' => "Moto and Vihecle Repaire", 'name_kh' => "ចំណាយជួសជុល ម៉ូតូ ឬ​ ឡាន", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5015, 'name_en' => "Interest Expense", 'name_kh' => "ចំណាយសងការប្រាក់", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5016, 'name_en' => "Incentive Expense", 'name_kh' => "ចំណាយប្រាក់លើកទឹកចិត្ត", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5017, 'name_en' => "Supporting Fee for Head Office", 'name_kh' => "ចំណាយថ្លៃសេវាគាំទ្រទៅការិយាល័យកណ្តាល", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5019, 'name_en' => "Customer dead or disabilities", 'name_kh' => "ចំណាយលុបបំណុលអតិថិជនស្លាប់ ឬពិការទាំងស្រុង", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5020, 'name_en' => "Loan Guarantee Expense", 'name_kh' => "ចំណាយសំណងធា​នារ៉ាប់រង អតិថិជន ស្លាប់ ឬពិការទាំងស្រុង", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5021, 'name_en' => "Cancel Penalty Expense", 'name_kh' => "ចំណាយលុបប្រាក់ពិន័យអតិថិជន", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5022, 'name_en' => "Staff Insurance Expense", 'name_kh' => "ចំណាយសំណងធា​នារ៉ាប់រង បុគ្គលិក", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5023, 'name_en' => "Pension Fund 2% Expense", 'name_kh' => "ចំណាយប្រាក់សោធន៍បន្ថែម២%", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5024, 'name_en' => "Copy Expense", 'name_kh' => "ចំណាយថតចម្លងឯកសារ", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5025, 'name_en' => "Manager Fee Expense", 'name_kh' => "ចំណាយប្រាក់ឈ្នួលប្រធានភូមិភាគតាមសាខា", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5026, 'name_en' => "Loan Oustanding Adjustment Expense", 'name_kh' => "ចំណាយកែតម្រូវប្រាក់កម្ចី", 'account_type_id' => 5, 'group' => 5000],
            ['code' => 5027, 'name_en' => "Staff Bonus Expense", 'name_kh' => "ចំណាយប្រាក់ឧបត្ថម្ភចូលឆ្នាំនិងភ្ជុំបិណ្ឌ", 'account_type_id' => 5, 'group' => 5000],

        ];

        $accounting = [
            ['code' => 10000, 'name_en' => "Assets", 'name_kh' => "Assets", 'account_type_id' => 1, 'group' => null],
            ['code' => 20000, 'name_en' => "Liabilities", 'name_kh' => "Liabilities", 'account_type_id' => 2, 'group' => null],
            ['code' => 30000, 'name_en' => "Equities", 'name_kh' => "Equities", 'account_type_id' => 3, 'group' => null],
            ['code' => 40000, 'name_en' => "Income Tax payable", 'name_kh' => "Income", 'account_type_id' => 4, 'group' => null],
            ['code' => 50000, 'name_en' => "Cost of Goods Sold", 'name_kh' => "Cost of Goods Sold", 'account_type_id' => 5, 'group' => null],
            ['code' => 60000, 'name_en' => "Expense", 'name_kh' => "Expense", 'account_type_id' => 5, 'group' => null],
            ['code' => 70000, 'name_en' => "Other Income", 'name_kh' => "Other Income", 'account_type_id' => 4, 'group' => null],
            ['code' => 10010, 'name_en' => "Current Assets", 'name_kh' => "Current Assets", 'account_type_id' => 1, 'group' => 10000],
            ['code' => 10020, 'name_en' => "Cash and Cash Equivalents", 'name_kh' => "Cash and Cash Equivalents", 'account_type_id' => 1, 'group' => 10000],
            ['code' => 10021, 'name_en' => "Cash On Hand", 'name_kh' => "សាច់ប្រាក់ក្នុងដៃ", 'account_type_id' => 1, 'group' => 10020],
            ['code' => 10022, 'name_en' => "Cash In Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារ", 'account_type_id' => 1, 'group' => 10020],
            ['code' => 10023, 'name_en' => "Cash in Aclida Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារអេស៊ីលីដា", 'account_type_id' => 1, 'group' => 10022],
            ['code' => 10024, 'name_en' => "Cash in ABA Bank", 'name_kh' => "សាច់ប្រាក់ក្នុងធនាគារអេប៊ីអេ", 'account_type_id' => 1, 'group' => 10022],
            ['code' => 10030, 'name_en' => "Petty Cash", 'name_kh' => "សាច់ប្រាក់បន្តិចបន្តួច", 'account_type_id' => 1, 'group' => 10020],
            ['code' => 15000, 'name_en' => "Long Term Assets", 'name_kh' => "Long Term Assets", 'account_type_id' => 1, 'group' => 10000],
            ['code' => 15010, 'name_en' => "Property, Plant and Equipment", 'name_kh' => "Property, Plant and Equipment", 'account_type_id' => 1, 'group' => 10000],
            ['code' => 15011, 'name_en' => "Land", 'name_kh' => "ដី", 'account_type_id' => 1, 'group' => 15010],
            ['code' => 16011, 'name_en' => "Accum Depre. Land", 'name_kh' => "ដី រំលោះបង្គរ", 'account_type_id' => 1, 'group' => 15010],
            ['code' => 15012, 'name_en' => "Buildings", 'name_kh' => "អាគារ", 'account_type_id' => 1, 'group' => 15010],
            ['code' => 15019, 'name_en' => "Software", 'name_kh' => "ប្រព័ន្ធគ្រប់គ្រងទិន្នន័យ", 'account_type_id' => 1, 'group' => 15010],
            ['code' => 16019, 'name_en' => "Accum Amort. Software", 'name_kh' => "ប្រព័ន្ធគ្រប់គ្រងទិន្នន័យ រំលោះបង្គរ", 'account_type_id' => 1, 'group' => 15010],
            ['code' => 20010, 'name_en' => "Current Liabilities", 'name_kh' => "Current Liabilities", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20020, 'name_en' => "Accounts Payable", 'name_kh' => "គណនីត្រូវសង", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20030, 'name_en' => "Other Current Liabilities", 'name_kh' => "Other Current Liabilities", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20031, 'name_en' => "Payroll Payable", 'name_kh' => "ប្រាក់បៀវត្សរ៍ត្រូវសង", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20032, 'name_en' => "Interest Payable", 'name_kh' => "ការប្រាក់ត្រូវសង", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20033, 'name_en' => "Accrued Expenses", 'name_kh' => "បង្គរចំណាយ", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20034, 'name_en' => "Unearned Revenue", 'name_kh' => "ប្រាក់ចំណូលមិនទាន់ទទួលស្គាល់", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20035, 'name_en' => "Payroll Tax payable", 'name_kh' => "ពន្ធលើប្រាក់បៀវត្សរ៍ត្រូវបង់", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 20036, 'name_en' => "Income Tax payable", 'name_kh' => "ពន្ធលើប្រាក់ចំណូលត្រូវបង់", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 22000, 'name_en' => "Long Term Libilities", 'name_kh' => "Long Term Libilities", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 22010, 'name_en' => "Bank Long Term Debts", 'name_kh' => "បំណុលរយេះពេលវែងរបស់ធនាគារ", 'account_type_id' => 2, 'group' => 20000],
            ['code' => 30010, 'name_en' => "Owner's Capital", 'name_kh' => "ដើមទុនផុនម្ចាស់", 'account_type_id' => 3, 'group' => 30000],
            ['code' => 30020, 'name_en' => "Net Income", 'name_kh' => "ប្រាក់ចំណេញ", 'account_type_id' => 3, 'group' => 30000],
            ['code' => 30021, 'name_en' => "Retained earnings", 'name_kh' => "ប្រាក់ចំណេញរក្សាទុក", 'account_type_id' => 3, 'group' => 30000],
            ['code' => 40010, 'name_en' => "Sales Revenue", 'name_kh' => "ចំណូលពីការលក់", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 40020, 'name_en' => "Sales Discounts", 'name_kh' => "ការលក់បញ្ចុះតំលៃ", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 40030, 'name_en' => "Sale Returns and Allowances", 'name_kh' => "ការលក់ត្រឡប់មកវិញ និងប្រាក់ឧបត្ថម្ភ", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 40034, 'name_en' => "Services Revenue", 'name_kh' => "ចំណូលពីសេវាកម្ម", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 50010, 'name_en' => "Cost of Goods Sold", 'name_kh' => "ថ្លៃដើមទំនិញដែលបានលក់", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 50020, 'name_en' => "Purchase Cost", 'name_kh' => "ថ្លៃដើមដែលបានទិញ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 50030, 'name_en' => "Purchase Discounts", 'name_kh' => "ទិញបញ្ចុះតំលៃ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 50040, 'name_en' => "Purchase Returns and Allowances", 'name_kh' => "ការទិញត្រឡប់មកវិញ និងប្រាក់ឧបត្ថម្ភ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 70010, 'name_en' => "Gain on Sale of Assets", 'name_kh' => "ចំណូលលើការលក់ទ្រព្យសម្បត្តិ", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 70011, 'name_en' => "Interest Income", 'name_kh' => "ចំណូលការប្រាក់", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 70012, 'name_en' => "Insurance Claims", 'name_kh' => "ចំណូលការទាមទារធានារ៉ាប់រង", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 70013, 'name_en' => "Rent Income", 'name_kh' => "ចំណូលពីការជួល", 'account_type_id' => 4, 'group' => 40000],
            ['code' => 60100, 'name_en' => "Administrative", 'name_kh' => "Administrative", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60101, 'name_en' => "Salary Expense", 'name_kh' => "ចំណាយប្រាក់ខែបុគ្គលិក", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60102, 'name_en' => "Office Rental fee", 'name_kh' => "ចំណាយថ្លៃជួលការិយាល័យ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60103, 'name_en' => "Water Supply Expense", 'name_kh' => "ចំណាយថ្លៃទឹក", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60104, 'name_en' => "Electricity Expense", 'name_kh' => "ចំណាយថ្លៃអគ្គិសនី", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60105, 'name_en' => "Oil, Gasoline or Dissel Expense", 'name_kh' => "ចំណាយថ្លៃប្រេង សាំង ឬ ម៉ាស៊ូត", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60106, 'name_en' => "Office Supplies Expense", 'name_kh' => "ចំណាយថ្លៃសំភារៈការិយាល័យ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60107, 'name_en' => "Meal and Meeting Expense", 'name_kh' => "ចំណាយអាហារ និងការប្រជុំ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60108, 'name_en' => "Sale and Marketing Expense", 'name_kh' => "ចំណាយលើការលក់ និង ទីផ្សារ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60109, 'name_en' => "Repair and Maintenance Expense", 'name_kh' => "ចំណាយជួលជុល និងថែទាំ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60110, 'name_en' => "Internet Expense", 'name_kh' => "ចំណាយថ្លៃអ៊ិនធឺណិត", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60111, 'name_en' => "Software and Hosting Expense", 'name_kh' => "ចំណាយថ្លៃប្រព័ន្ធគ្រប់គ្រងទិន្នន័យ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60112, 'name_en' => "Commission Fee Expense", 'name_kh' => "ចំណាយថ្លៃកំរ៉ៃជើងសា", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60113, 'name_en' => "Business Licenses & Permit Expense", 'name_kh' => "ចំណាយថ្លៃអាជ្ញាប័ណ្ណអាជីវកម្ម", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60114, 'name_en' => "Legal Service Related Expense", 'name_kh' => "ចំណាយទាក់ទងសេវាច្បាប់", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60115, 'name_en' => "Public Relation Expense", 'name_kh' => "ចំណាយទំនាក់ទំនងសាធារណៈ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60116, 'name_en' => "Unskilled Labor Wages Expense", 'name_kh' => "ចំណាយថ្លៃឈ្នួលកម្មករអត់ជំនាញ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60117, 'name_en' => "Skilled Labor Wages Expense", 'name_kh' => "ចំណាយថ្លៃឈ្នួលកម្មករជំនាញ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60118, 'name_en' => "Subcontractors Wages Expense", 'name_kh' => "ចំណាយថ្លៃឈ្នួលអ្នកម៉ៅការបន្តរ", 'account_type_id' => 5, 'group' => 50000],
            ['code' => 60900, 'name_en' => "Other Expense", 'name_kh' => "Other Expense", 'account_type_id' => 5, 'group' => 50000],
        ];

        foreach ($loan as $val) {
            ChartAccount::create($val);
        }
    }
}
