<?php

namespace App\Services;

class QuotationCalculatorService
{
    public static function calculateSubsidies($data)
    {
        $capacity = (float) $data['capacity'];
        $quoteFor = $data['quoteFor'];
        $systemType = $data['systemType'];
        $state = $data['state'];
        $stateSubsidy = $data['statesubsidy'] ?? 'No';
        $centralSubsidy = $data['centralsubsidy'] ?? 'No';
        $rate = (float) $data['rate'];
        
        $totalPrice = $capacity * $rate;
        $energyGenerationPerMonth = $capacity * 120;
        $energyGenerationPerYear = $energyGenerationPerMonth * 12;
        
        $centralSubsidyAmount = 0;
        $stateSubsidyAmount = 0;
        $incostumerAccount = 0;
        
        // Enhanced subsidy logic based on React code
        if ($quoteFor === "RESIDENTIAL" && $systemType === "On-Grid") {
            if ($state === "Delhi") {
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000;
                    $stateSubsidyAmount = 30000;
                    $incostumerAccount = $capacity <= 3 ? $energyGenerationPerMonth * 3 : 
                                       ($capacity <= 10 ? $energyGenerationPerMonth * 2 : 0);
                } elseif ($stateSubsidy === "Yes" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = 30000;
                    $incostumerAccount = $capacity <= 3 ? $energyGenerationPerMonth * 3 : 
                                       ($capacity <= 10 ? $energyGenerationPerMonth * 2 : 0);
                }
            } elseif ($state === "UP") {
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = 78000;
                    $stateSubsidyAmount = 30000;
                } elseif ($stateSubsidy === "No" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = 0;
                }
            }
        }
        elseif ($quoteFor === "COMMERCIAL" && $systemType === "On-Grid") {
            $centralSubsidyAmount = 0;
            $stateSubsidyAmount = 0;
            $incostumerAccount = $capacity <= 200 ? $energyGenerationPerMonth * 1 : 0;
        }
        elseif ($quoteFor === "RWA" && $systemType === "On-Grid") {
            if ($state === "Delhi") {
                if ($stateSubsidy === "Yes" && $centralSubsidy === "Yes") {
                    $centralSubsidyAmount = $capacity * 18000;
                    $stateSubsidyAmount = $capacity * 2000;
                    $incostumerAccount = $capacity <= 3 ? $energyGenerationPerMonth * 3 : 
                                       ($capacity <= 10 ? $energyGenerationPerMonth * 2 : 0);
                } elseif ($stateSubsidy === "Yes" && $centralSubsidy === "No") {
                    $centralSubsidyAmount = 0;
                    $stateSubsidyAmount = $capacity * 2000;
                    $incostumerAccount = $capacity <= 3 ? $energyGenerationPerMonth * 3 : 
                                       ($capacity <= 10 ? $energyGenerationPerMonth * 2 : 0);
                }
            }
        }
        
        $fiveYearsGBI = $incostumerAccount * 60;
        $totalSubsidy = $centralSubsidyAmount + $stateSubsidyAmount;
        $effectiveCost = $totalPrice - $totalSubsidy;
        
        // Determine unit rate
        $unitRate = ($quoteFor === "COMMERCIAL") ? 12 : 7;
        
        return [
            'total_price' => $totalPrice,
            'central_subsidy_amount' => $centralSubsidyAmount,
            'state_subsidy_amount' => $stateSubsidyAmount,
            'total_subsidy' => $totalSubsidy,
            'effective_cost' => $effectiveCost,
            'monthly_energy_generation' => $energyGenerationPerMonth,
            'yearly_energy_generation' => $energyGenerationPerYear,
            'unit_rate' => $unitRate,
            'gbi_amount' => $incostumerAccount,
            'five_years_gbi' => $fiveYearsGBI,
        ];
    }
}