<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use App\Models\Quotation;
use PDF;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class QuotationController extends Controller
{
    public function generate(Request $request)
    {
        Log::info('=== QUOTATION GENERATE START ===');
        Log::info('Request data:', $request->all());
        
        try {
            // Enhanced validation with tataKit field
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'mobile' => 'required|string|regex:/^[0-9]{10}$/',
                'state' => 'required|string|in:Delhi,UP',
                'quoteFor' => 'required|string|in:RESIDENTIAL,COMMERCIAL,RWA',
                'systemType' => 'required|string|in:On-Grid,Off-Grid,Hybrid',
                'capacity' => 'required|numeric|min:1|max:1000',
                'rate' => 'required|numeric|min:1',
                'maintenance' => 'required|string',
                'statesubsidy' => 'required|string|in:Yes,No',
                'centralsubsidy' => 'required|string|in:Yes,No',
                'tataKit' => 'required|string|in:Yes,No',
                'battery' => 'nullable|string|in:VRLA,Li-Ion',
                'hour' => 'nullable|integer|min:1|max:8',
            ]);

            if ($validator->fails()) {
                Log::error('Validation failed', $validator->errors()->toArray());
                return response()->json(['errors' => $validator->errors()], 422);
            }

            // Get authenticated user
            $user = $request->user();
            Log::info('User found', ['user_id' => $user->id, 'user_name' => $user->name]);
            
            // Calculate all values with CORRECT LOGIC including tataKit
            $calculations = $this->calculateSubsidies($request->all());
            Log::info('Calculations completed', $calculations);
            
            // Generate PDF using Blade template
            $pdfContent = $this->generateQuotationPDF($request->all(), $user, $calculations);
            Log::info('PDF generated successfully');
            
            // Save PDF to storage
            $filename = 'quotation_'.time().'_'.str_replace(' ', '_', $request->name).'.pdf';
            $filePath = 'quotations/'.$filename;
            Storage::put($filePath, $pdfContent);
            Log::info('PDF saved to storage', ['file_path' => $filePath]);
            
            // Get ALL columns from the database table
            $tableColumns = Schema::getColumnListing('quotations');
            Log::info('Available columns:', $tableColumns);
            
            // Build data dynamically based on what columns exist
            $quotationData = [
                'user_id' => $user->id,
                'customer_name' => $request->name,
                'customer_mobile' => $request->mobile,
                'state' => $request->state,
                'file_path' => $filePath,
                'total_amount' => $calculations['total_price'],
            ];
            
            // Add fields that exist in the database - INCLUDING tata_kit
            $fieldMappings = [
                'quote_for' => $request->quoteFor,
                'system_type' => $request->systemType,
                'capacity' => $request->capacity,
                'rate' => $request->rate,
                'maintenance_period' => $request->maintenance ?? '1 Year',
                'tata_kit' => $request->tataKit,
                'battery_type' => $request->battery,
                'battery_backup_hours' => $request->hour,
                'state_subsidy' => $request->statesubsidy ?? 'No',
                'central_subsidy' => $request->centralsubsidy ?? 'No',
            ];
            
            foreach ($fieldMappings as $dbField => $value) {
                if (in_array($dbField, $tableColumns)) {
                    $quotationData[$dbField] = $value;
                }
            }
            
            // Add calculated fields if they exist
            $calculatedFields = [
                'central_subsidy_amount' => $calculations['central_subsidy_amount'],
                'state_subsidy_amount' => $calculations['state_subsidy_amount'],
                'total_subsidy' => $calculations['total_subsidy'],
                'effective_cost' => $calculations['effective_cost'],
                'monthly_energy_generation' => $calculations['monthly_energy_generation'],
                'yearly_energy_generation' => $calculations['yearly_energy_generation'],
                'gbi_amount' => $calculations['gbi_amount'],
                'five_years_gbi' => $calculations['five_years_gbi'],
                'yearly_energy_savings' => $calculations['yearly_energy_savings'],
                'yearly_gbi_income' => $calculations['yearly_gbi_income'],
                'total_yearly_savings' => $calculations['total_yearly_savings'],
                'roi_years' => $calculations['roi_years'],
            ];
            
            foreach ($calculatedFields as $dbField => $value) {
                if (in_array($dbField, $tableColumns)) {
                    $quotationData[$dbField] = $value;
                }
            }
            
            Log::info('Final quotation data to insert:', $quotationData);
            
            $quotation = Quotation::create($quotationData);
            Log::info('Quotation record created', ['quotation_id' => $quotation->id]);
            
            return response()->json([
                'success' => true,
                'quotation_id' => $quotation->id,
                'pdf_url' => Storage::url($filePath),
                'pdf_base64' => base64_encode($pdfContent),
                'calculations' => $calculations,
                'message' => 'Quotation generated successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error('Quotation generation error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Internal server error: ' . $e->getMessage(),
                'message' => 'Failed to generate quotation'
            ], 500);
        }
    }

    private function calculateSubsidies($data)
    {
        $capacity = (float) $data['capacity'];
        $quoteFor = $data['quoteFor'];
        $systemType = $data['systemType'];
        $state = $data['state'];
        $stateSubsidy = $data['statesubsidy'] ?? 'No';
        $centralSubsidy = $data['centralsubsidy'] ?? 'No';
        $tataKit = $data['tataKit'] ?? 'No';
        $rate = (float) $data['rate'];
        
        $totalPrice = $capacity * $rate;
        $energyGenerationPerMonth = $capacity * 120; // 120 units per kW per month
        $energyGenerationPerYear = $energyGenerationPerMonth * 12;
        
        $centralSubsidyAmount = 0;
        $stateSubsidyAmount = 0;
        $gbiAmount = 0;
        
        // REAL SUBSIDY LOGIC BASED ON ORIGINAL SOURCE
        if ($quoteFor === "RESIDENTIAL" && $systemType === "On-Grid") {
            if ($state === "Delhi") {
                // Delhi Residential On-Grid with both subsidies
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000; // Fixed central subsidy
                    $stateSubsidyAmount = 30000;   // Fixed state subsidy
                    
                    // GBI Calculation based on capacity
                    if ($capacity <= 3) {
                        $gbiAmount = $energyGenerationPerMonth * 3; // ₹3 per unit for ≤ 3kW
                    } elseif ($capacity <= 10) {
                        $gbiAmount = $energyGenerationPerMonth * 2; // ₹2 per unit for 3-10kW
                    }
                } 
                // Delhi Residential On-Grid with only state subsidy
                elseif ($stateSubsidy === "Yes" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = 30000; // Only state subsidy
                    
                    // GBI still applies
                    if ($capacity <= 3) {
                        $gbiAmount = $energyGenerationPerMonth * 3;
                    } elseif ($capacity <= 10) {
                        $gbiAmount = $energyGenerationPerMonth * 2;
                    }
                }
                // Delhi Residential On-Grid with only central subsidy
                elseif ($stateSubsidy === "No" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000; // Only central subsidy
                    $stateSubsidyAmount = 0;
                    
                    // GBI still applies
                    if ($capacity <= 3) {
                        $gbiAmount = $energyGenerationPerMonth * 3;
                    } elseif ($capacity <= 10) {
                        $gbiAmount = $energyGenerationPerMonth * 2;
                    }
                }
            } 
            elseif ($state === "UP") {
                // UP State Residential On-Grid
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000;
                    $stateSubsidyAmount = 30000;
                    // UP may have different GBI rules - adjust as needed
                } elseif ($stateSubsidy === "Yes" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = 30000;
                } elseif ($stateSubsidy === "No" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000;
                    $stateSubsidyAmount = 0;
                }
                // No subsidy case is handled by default values
            }
        }
        // COMMERCIAL SECTOR LOGIC
        elseif ($quoteFor === "COMMERCIAL" && $systemType === "On-Grid") {
            // Commercial typically doesn't get direct subsidies but may get GBI
            $centralSubsidyAmount = 0;
            $stateSubsidyAmount = 0;
            
            // Commercial GBI: ₹1 per unit for first 200kW
            if ($capacity <= 200) {
                $gbiAmount = $energyGenerationPerMonth * 1;
            }
        }
        // RWA (Resident Welfare Association) LOGIC
        elseif ($quoteFor === "RWA" && $systemType === "On-Grid") {
            if ($state === "Delhi") {
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    // RWA subsidies are per kW
                    $centralSubsidyAmount = $capacity * 18000; // ₹18,000 per kW
                    $stateSubsidyAmount = $capacity * 2000;    // ₹2,000 per kW
                    
                    // RWA GBI
                    if ($capacity <= 3) {
                        $gbiAmount = $energyGenerationPerMonth * 3;
                    } elseif ($capacity <= 10) {
                        $gbiAmount = $energyGenerationPerMonth * 2;
                    }
                } elseif ($stateSubsidy === "Yes" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = $capacity * 2000; // Only state subsidy
                    
                    if ($capacity <= 3) {
                        $gbiAmount = $energyGenerationPerMonth * 3;
                    } elseif ($capacity <= 10) {
                        $gbiAmount = $energyGenerationPerMonth * 2;
                    }
                }
            }
        }
        // OFF-GRID AND HYBRID SYSTEMS - Typically no subsidies
        elseif ($systemType === "Off-Grid" || $systemType === "Hybrid") {
            $centralSubsidyAmount = 0;
            $stateSubsidyAmount = 0;
            $gbiAmount = 0;
        }
        
        // ADJUST RATE BASED ON TATA KIT SELECTION
        if ($tataKit === "Yes") {
            Log::info('Tata Kit selected - may affect component pricing');
        }
        
        $fiveYearsGBI = $gbiAmount * 60; // 5 years = 60 months
        $totalSubsidy = $centralSubsidyAmount + $stateSubsidyAmount;
        $effectiveCost = $totalPrice - $totalSubsidy;
        
        // Determine unit rate for ROI calculation
        $unitRate = ($quoteFor === "COMMERCIAL") ? 12 : 7;
        
        // FIXED: Calculate yearly savings and ROI correctly
        $yearlyEnergySavings = $energyGenerationPerYear * $unitRate;
        $yearlyGBI = $gbiAmount * 12; // GBI per year (monthly GBI × 12)
        $totalYearlySavings = $yearlyEnergySavings + $yearlyGBI;
        
        // ROI in years = Effective Cost / Total Yearly Savings
        $roiYears = $totalYearlySavings > 0 ? $effectiveCost / $totalYearlySavings : 0;
        
        return [
            'total_price' => $totalPrice,
            'central_subsidy_amount' => $centralSubsidyAmount,
            'state_subsidy_amount' => $stateSubsidyAmount,
            'total_subsidy' => $totalSubsidy,
            'effective_cost' => $effectiveCost,
            'monthly_energy_generation' => $energyGenerationPerMonth,
            'yearly_energy_generation' => $energyGenerationPerYear,
            'unit_rate' => $unitRate,
            'gbi_amount' => $gbiAmount,
            'five_years_gbi' => $fiveYearsGBI,
            'yearly_energy_savings' => $yearlyEnergySavings, // NEW: For ROI calculation
            'yearly_gbi_income' => $yearlyGBI, // NEW: For ROI calculation
            'total_yearly_savings' => $totalYearlySavings, // NEW: For ROI calculation
            'roi_years' => $roiYears, // NEW: Correct ROI
            'tata_kit_selected' => $tataKit,
        ];
    }

    private function generateQuotationPDF($data, $user, $calculations)
    {
        // Get additional details for the template
        $batteryDetails = $this->getBatteryDetails($data);
        $inverterDetails = $this->getInverterDetails($data);
        $panelDetails = $this->getPanelDetails($data);
        
        // Load images from the correct location: public/storage/images/
        $images = $this->loadImages($data);
        
        // Prepare data for Blade template
        $templateData = [
            'data' => $data,
            'user' => $user,
            'calculations' => $calculations,
            'batteryDetails' => $batteryDetails,
            'inverterDetails' => $inverterDetails,
            'panelDetails' => $panelDetails,
            'images' => $images,
            'systemImage' => $this->getSystemImage($data, $images),
            'today' => date('Y-m-d'),
        ];
        
        // Load the Blade template
        $html = view('quotations.template', $templateData)->render();
        
        // Generate PDF
        $pdf = PDF::loadHTML($html);
        $pdf->setPaper('a4', 'portrait');
        $pdf->setOptions([
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
            'dpi' => 96,
            'defaultFont' => 'dejavu sans',
            'margin_top' => 15,
            'margin_right' => 15,
            'margin_bottom' => 15,
            'margin_left' => 15,
        ]);
        
        return $pdf->output();
    }

    private function loadImages($data)
    {
        $images = [
            'logo' => '',
            'solar' => '',
            'offgrid' => '',
            'hybrid' => '',
            'gbi' => ''
        ];
        
        try {
            // Correct path: public/storage/images/
            $imageDir = public_path('storage/images/');
            
            // Logo
            if (file_exists($imageDir . 'logo.jpg')) {
                $images['logo'] = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($imageDir . 'logo.jpg'));
            }
            
            // System images
            if (file_exists($imageDir . 'solarimg.png')) {
                $images['solar'] = 'data:image/png;base64,' . base64_encode(file_get_contents($imageDir . 'solarimg.png'));
            }
            
            if (file_exists($imageDir . 'Offgridsolar.png')) {
                $images['offgrid'] = 'data:image/png;base64,' . base64_encode(file_get_contents($imageDir . 'Offgridsolar.png'));
            }
            
            if (file_exists($imageDir . 'hybrid.png')) {
                $images['hybrid'] = 'data:image/png;base64,' . base64_encode(file_get_contents($imageDir . 'hybrid.png'));
            }
            
            if (file_exists($imageDir . 'gbi.png')) {
                $images['gbi'] = 'data:image/png;base64,' . base64_encode(file_get_contents($imageDir . 'gbi.png'));
            }
            
        } catch (\Exception $e) {
            Log::warning('Error loading images: ' . $e->getMessage());
            // Return empty images array if there's an error
        }
        
        return $images;
    }

    private function getSystemImage($data, $images)
    {
        switch ($data['systemType']) {
            case 'On-Grid':
                return $images['solar'];
            case 'Off-Grid':
                return $images['offgrid'];
            case 'Hybrid':
                return $images['hybrid'];
            default:
                return $images['solar'];
        }
    }

    private function getBatteryDetails($data)
    {
        if ($data['systemType'] === "On-Grid") {
            return "No battery required";
        }
        
        if (($data['battery'] ?? '') === "VRLA" && isset($data['hour'])) {
            $batteryCount = round(($data['capacity'] * $data['hour'] * 1.5) / 2.4);
            return "12V 200AH {$batteryCount} Nos";
        } elseif (($data['battery'] ?? '') === "Li-Ion" && isset($data['hour'])) {
            $batteryCount = round(($data['capacity'] * $data['hour'] * 1.5) / 9.6);
            return "48V 200AH {$batteryCount} Nos";
        }
        
        return "Battery details not specified";
    }

    private function getInverterDetails($data)
    {
        // FIXED: Tata Kit affects inverter selection
        if ($data['tataKit'] === 'Yes') {
            return 'TATA';
        }
        
        if ($data['systemType'] === 'Hybrid') {
            return 'Deye/Cellcronics/Lux Powertech/Equivalent';
        } elseif ($data['systemType'] === 'Off-Grid') {
            return 'Luminous/UTL/Eastman/Equivalent';
        } else {
            return 'Sungrow/Luminious/Growatt/Equivalent';
        }
    }

    private function getPanelDetails($data)
    {
        // FIXED: Tata Kit affects panel selection
        return ($data['tataKit'] === 'Yes') ? 'TATA' : 'Adani/Vikram/Waaree/Equivalent';
    }

    // Existing methods for other endpoints
    public function index(Request $request)
    {
        $quotations = Quotation::with('user')->orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'quotations' => $quotations]);
    }

    public function myQuotations(Request $request)
    {
        $quotations = Quotation::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json(['success' => true, 'quotations' => $quotations]);
    }

    public function show($id)
    {
        $quotation = Quotation::with('user')->find($id);
        if (!$quotation) {
            return response()->json(['success' => false, 'message' => 'Quotation not found'], 404);
        }
        return response()->json(['success' => true, 'quotation' => $quotation]);
    }

    public function destroy($id)
    {
        $quotation = Quotation::find($id);
        if (!$quotation) {
            return response()->json(['success' => false, 'message' => 'Quotation not found'], 404);
        }
        if (Storage::exists($quotation->file_path)) {
            Storage::delete($quotation->file_path);
        }
        $quotation->delete();
        return response()->json(['success' => true, 'message' => 'Quotation deleted successfully']);
    }
}