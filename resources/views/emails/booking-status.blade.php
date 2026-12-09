<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5;">
    <h2 style="color: #d97706;">{{ $heading }}</h2>
    <p>{{ $bodyText }}</p>

    @if (count($details))
        <table cellpadding="6" cellspacing="0" border="0" style="border-collapse: collapse; margin-top: 12px;">
            @foreach ($details as $label => $value)
                <tr>
                    <td style="font-weight: bold; color: #475569;">{{ $label }}:</td>
                    <td>{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif

    <p style="margin-top: 20px; font-size: 12px; color: #64748b;">
        Prima Car Rental — Kingdom of Bahrain
    </p>
</body>
</html>
