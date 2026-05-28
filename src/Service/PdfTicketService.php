<?php

namespace App\Service;

use App\Entity\Registration;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Symfony\Component\HttpFoundation\Response;

class PdfTicketService
{
    public function __construct(
        private string $projectDir,
    ) {}

    public function generateTicketHtml(Registration $reg): string
    {
        $qrData = sprintf(
            'ISM Summit Ticket | %s | %s | %s',
            $reg->getTicketNumber(),
            $reg->getFullName(),
            $reg->getSummit()?->getTitle()
        );

        $qrCode = Builder::create()
            ->writer(new PngWriter())
            ->data($qrData)
            ->encoding(new Encoding('UTF-8'))
            ->errorCorrectionLevel(ErrorCorrectionLevel::High)
            ->size(200)
            ->margin(10)
            ->build();

        $qrBase64 = base64_encode($qrCode->getString());

        $summit = $reg->getSummit();

        return $this->renderTicketTemplate($reg, $summit, $qrBase64);
    }

    private function renderTicketTemplate(Registration $reg, $summit, string $qrBase64): string
    {
        $date = $summit?->getEventDate()?->format('l, F j, Y') ?? '';
        $statusBadge = match($reg->getStatus()) {
            'confirmed' => '<span style="background:#28a745;color:#fff;padding:4px 12px;border-radius:20px;font-size:12px;">CONFIRMED</span>',
            'cancelled' => '<span style="background:#dc3545;color:#fff;padding:4px 12px;border-radius:20px;font-size:12px;">CANCELLED</span>',
            default => '<span style="background:#ffc107;color:#000;padding:4px 12px;border-radius:20px;font-size:12px;">PENDING</span>',
        };

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>ISM Summit Ticket - {$reg->getTicketNumber()}</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: Arial, sans-serif; background: #f5f5f5; }
  .ticket-wrapper { padding: 20px; max-width: 800px; margin: 0 auto; }
  .ticket { background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 20px rgba(0,0,0,0.1); display: flex; }
  .ticket-left { background: linear-gradient(135deg, #1B3A6B 0%, #2a5298 100%); color: #fff; width: 260px; min-width: 260px; padding: 30px 20px; display: flex; flex-direction: column; align-items: center; justify-content: space-between; }
  .ticket-right { flex: 1; padding: 30px; }
  .ism-logo { font-size: 36px; font-weight: 900; letter-spacing: 2px; color: #E8A020; margin-bottom: 4px; }
  .ism-sub { font-size: 9px; letter-spacing: 1px; color: rgba(255,255,255,0.8); text-transform: uppercase; text-align: center; margin-bottom: 20px; }
  .qr-box { background: #fff; padding: 10px; border-radius: 8px; }
  .ticket-num { font-size: 11px; margin-top: 12px; color: rgba(255,255,255,0.7); letter-spacing: 1px; }
  .ticket-num strong { display: block; color: #fff; font-size: 13px; margin-top: 2px; word-break: break-all; text-align: center; }
  .event-title { font-size: 22px; font-weight: 700; color: #1B3A6B; margin-bottom: 8px; }
  .divider { height: 3px; background: linear-gradient(90deg, #E8A020, #1B3A6B); border-radius: 2px; margin: 16px 0; }
  .detail-row { display: flex; margin: 8px 0; font-size: 13px; }
  .detail-label { color: #888; min-width: 120px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }
  .detail-value { color: #222; font-weight: 500; }
  .guest-name { font-size: 24px; font-weight: 700; color: #1B3A6B; margin: 16px 0 4px; }
  .footer-note { font-size: 11px; color: #aaa; margin-top: 20px; padding-top: 16px; border-top: 1px solid #eee; }
  .dashed-sep { border-left: 3px dashed #ddd; margin: 0 10px; }
</style>
</head>
<body>
<div class="ticket-wrapper">
  <div class="ticket">
    <div class="ticket-left">
      <div>
        <div class="ism-logo">ISM</div>
        <div class="ism-sub">International School<br>of Management</div>
      </div>
      <div class="qr-box">
        <img src="data:image/png;base64,{$qrBase64}" width="160" height="160" alt="QR Code" />
      </div>
      <div class="ticket-num">
        Ticket Number
        <strong>{$reg->getTicketNumber()}</strong>
      </div>
    </div>
    <div class="dashed-sep"></div>
    <div class="ticket-right">
      <div class="event-title">{$summit?->getTitle()}</div>
      <div>{$statusBadge}</div>
      <div class="divider"></div>
      <div class="guest-name">{$reg->getFullName()}</div>
      <div class="detail-row"><span class="detail-label">📍 Location</span><span class="detail-value">{$summit?->getLocation()}, {$summit?->getCity()}</span></div>
      <div class="detail-row"><span class="detail-label">📅 Date</span><span class="detail-value">{$date}</span></div>
      <div class="detail-row"><span class="detail-label">🍽️ Meal</span><span class="detail-value">{$reg->getMealPreferenceLabel()}</span></div>
      <div class="detail-row"><span class="detail-label">✉️ Email</span><span class="detail-value">{$reg->getEmail()}</span></div>
      {$this->companyRow($reg)}
      <div class="footer-note">
        Please present this ticket (printed or digital) at the event check-in.<br>
        For questions: <strong>events@ism.de</strong>
      </div>
    </div>
  </div>
</div>
</body>
</html>
HTML;
    }

    private function companyRow(Registration $reg): string
    {
        if (!$reg->getCompany()) return '';
        return '<div class="detail-row"><span class="detail-label">🏢 Company</span><span class="detail-value">' . htmlspecialchars($reg->getCompany()) . '</span></div>';
    }
}
