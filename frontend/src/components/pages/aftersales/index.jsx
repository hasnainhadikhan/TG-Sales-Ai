import { useState, useEffect } from 'react'
import { toast } from 'react-hot-toast'
import modulesService from '../../../services/modulesService'
import { motion } from 'framer-motion'
import { GlassCard } from '../../ui/GlassCard'
import Button from '../../ui/Button'
import Table from '../../ui/Table'
import Counter from '../../ui/Counter'
import Modal from '../../ui/Modal'
import { Input, Select } from '../../ui/Input'
import { Plus, RefreshCcw, DollarSign, Users, AlertTriangle, Heart } from 'lucide-react'

const RECORDS = [
  { id: 1, client: 'Acme Corp', product: 'ERP Suite', type: 'Renewal', status: 'active', nps: 9, mrr: 7500, since: '2023-01-15' },
  { id: 2, client: 'TechFlow Inc', product: 'CRM Pro', type: 'Upsell', status: 'at-risk', nps: 6, mrr: 2000, since: '2022-08-01' },
  { id: 3, client: 'Global Logistics', product: 'Analytics', type: 'Renewal', status: 'active', nps: 8, mrr: 5200, since: '2021-03-20' },
  { id: 4, client: 'RetailMax', product: 'POS Platform', type: 'Cross-sell', status: 'churned', nps: 4, mrr: 0, since: '2023-06-10' },
  { id: 5, client: 'HealthSync', product: 'Portal', type: 'Renewal', status: 'active', nps: 10, mrr: 3800, since: '2024-01-01' },
]

const STATUS_STYLE = {
  active: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
  'at-risk': 'text-amber-400 bg-amber-500/10 border-amber-500/20',
  churned: 'text-rose-400 bg-rose-500/10 border-rose-500/20',
}

const KPI_STYLE = {
  indigo: 'bg-indigo-500/10 border-indigo-500/20 text-indigo-400',
  emerald: 'bg-emerald-500/10 border-emerald-500/20 text-emerald-400',
  rose: 'bg-rose-500/10 border-rose-500/20 text-rose-400',
  cyan: 'bg-cyan-500/10 border-cyan-500/20 text-cyan-400',
}

const npsColor = (n) => n >= 9 ? 'text-emerald-400' : n >= 7 ? 'text-amber-400' : 'text-rose-400'

const EMPTY_FORM = {
  client: '',
  product: 'ERP Suite',
  type: 'Renewal',
  status: 'active',
  nps: 10,
  mrr: 5000,
  since: new Date().toISOString().split('T')[0],
}

export default function AfterSales() {
  const [records, setRecords] = useState([])
  const [showModal, setShowModal] = useState(false)
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState(EMPTY_FORM)

  useEffect(() => { fetchCustomers() }, [])

  const fetchCustomers = async () => {
    try {
      const res = await modulesService.getCustomers()
      const rows = res.data?.data ?? []
      setRecords(rows.map(c => ({
        id: c.id, client: c.client_name, product: c.product || '—', type: c.type || '—',
        status: c.status || 'active', nps: c.nps ?? 0, mrr: Number(c.mrr) || 0,
        since: c.customer_since || c.created_at,
      })))
    } catch (err) {
      if (err?.response?.status === 401) toast.error('Please sign in to view customers')
      else toast.error('Failed to load customers')
    }
  }

  const totalMRR = records.reduce((a, r) => a + r.mrr, 0)
  const avgNPS = records.length ? Math.round(records.reduce((a, r) => a + r.nps, 0) / records.length) : 0

  const handleAddCustomer = async (e) => {
    e.preventDefault()
    if (!formData.client) {
      toast.error('Please enter a customer name')
      return
    }
    setSaving(true)
    const t = toast.loading('Saving customer to database...')
    try {
      await modulesService.createCustomer({
        client_name: formData.client,
        product: formData.product,
        type: formData.type,
        status: formData.status,
        nps: parseInt(formData.nps) || 0,
        mrr: parseFloat(formData.mrr) || 0,
        customer_since: formData.since || null,
      })
      toast.success('Customer added and saved!', { id: t })
      setShowModal(false)
      setFormData(EMPTY_FORM)
      fetchCustomers()
    } catch (err) {
      toast.error(err?.response?.status === 401 ? 'Not authorized — please sign in again' : (err?.response?.data?.message || 'Failed to save customer'), { id: t })
    } finally { setSaving(false) }
  }

  const columns = [
    {
      label: 'Client',
      key: 'client',
      render: (val) => <span className="text-white font-medium">{val}</span>
    },
    {
      label: 'Product',
      key: 'product',
      render: (val) => <span className="text-slate-400 font-medium">{val}</span>
    },
    {
      label: 'Type',
      key: 'type',
      render: (val) => <span className="text-slate-300 font-bold text-xs">{val}</span>
    },
    {
      label: 'Status',
      key: 'status',
      render: (val) => (
        <span className={`text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border ${STATUS_STYLE[val]}`}>
          {val.replace('-', ' ')}
        </span>
      )
    },
    {
      label: 'MRR',
      key: 'mrr',
      render: (val) => <span className="text-slate-300 font-bold">{val > 0 ? `$${val.toLocaleString()}` : '—'}</span>
    },
    {
      label: 'NPS',
      key: 'nps',
      render: (val) => <span className={`font-bold ${npsColor(val)}`}>{val}/10</span>
    },
    {
      label: 'Since',
      key: 'since',
      render: (val) => <span className="text-slate-400 text-xs font-medium">{new Date(val).toLocaleDateString()}</span>
    },
  ]

  return (
    <div className="space-y-10 pb-20">
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div>
          <motion.div
            initial={{ opacity: 0, x: -20 }}
            animate={{ opacity: 1, x: 0 }}
            className="flex items-center gap-3 mb-2"
          >
            <div className="w-8 h-8 rounded-lg bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center">
              <RefreshCcw size={18} className="text-indigo-400" />
            </div>
            <span className="text-[10px] font-bold text-indigo-400 uppercase tracking-[0.3em]">Customer Success</span>
          </motion.div>
          <h1 className="text-5xl font-black text-white tracking-tightest">After Sales</h1>
          <p className="text-slate-500 text-sm mt-2 font-medium max-w-md">Track renewals, monitor account health, and grow recurring revenue with NPS insights.</p>
        </div>
        <div className="flex items-center gap-4">
          <Button variant="primary" size="md" icon={<Plus size={18} />} onClick={() => setShowModal(true)}>Add Customer</Button>
        </div>
      </div>

      {/* KPIs */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        {[
          { label: 'Total MRR', value: `$${(totalMRR / 1000).toFixed(1)}k`, icon: DollarSign, color: 'indigo', raw: false },
          { label: 'Active Accounts', value: records.filter(r => r.status === 'active').length, icon: Users, color: 'emerald', raw: true },
          { label: 'At Risk', value: records.filter(r => r.status === 'at-risk').length, icon: AlertTriangle, color: 'rose', raw: true },
          { label: 'Avg NPS', value: avgNPS, icon: Heart, color: 'cyan', raw: true },
        ].map((k, i) => (
          <GlassCard key={k.label} delay={i * 0.1}>
            <div className="flex items-center gap-4 mb-4">
              <div className={`p-2 rounded-lg border ${KPI_STYLE[k.color]}`}>
                <k.icon size={16} />
              </div>
              <p className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">{k.label}</p>
            </div>
            <p className="text-3xl font-black text-white tracking-tighter">
              {k.raw ? <Counter value={k.value} /> : k.value}
            </p>
          </GlassCard>
        ))}
      </div>

      <Table columns={columns} data={records} />

      {/* Add Customer Modal */}
      <Modal
        open={showModal}
        onClose={() => setShowModal(false)}
        title="Add New Customer"
        footer={
          <>
            <Button variant="secondary" onClick={() => setShowModal(false)}>Cancel</Button>
            <Button variant="primary" onClick={handleAddCustomer}>Add Customer</Button>
          </>
        }
      >
        <form onSubmit={handleAddCustomer} className="space-y-6">
          <Input
            label="Client Name"
            value={formData.client}
            onChange={e => setFormData({ ...formData, client: e.target.value })}
            placeholder="e.g. Acme Corp"
          />
          <Input
            label="Product"
            value={formData.product}
            onChange={e => setFormData({ ...formData, product: e.target.value })}
            placeholder="e.g. ERP Suite"
          />
          <div className="grid grid-cols-2 gap-4">
            <Select
              label="Type"
              value={formData.type}
              onChange={e => setFormData({ ...formData, type: e.target.value })}
            >
              <option value="Renewal">Renewal</option>
              <option value="Upsell">Upsell</option>
              <option value="Cross-sell">Cross-sell</option>
              <option value="New">New</option>
            </Select>
            <Input
              label="MRR ($)"
              type="number"
              value={formData.mrr}
              onChange={e => setFormData({ ...formData, mrr: e.target.value })}
              placeholder="0.00"
            />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input
              label="NPS Score (0-10)"
              type="number"
              value={formData.nps}
              onChange={e => setFormData({ ...formData, nps: e.target.value })}
              placeholder="10"
            />
            <Input
              label="Customer Since"
              type="date"
              value={formData.since}
              onChange={e => setFormData({ ...formData, since: e.target.value })}
            />
          </div>
        </form>
      </Modal>
    </div>
  )
}
