import { useState, useEffect } from 'react'
import { toast } from 'react-hot-toast'
import modulesService from '../../../services/modulesService'
import { motion } from 'framer-motion'
import { GlassCard } from '../../ui/GlassCard'
import Button from '../../ui/Button'
import Table from '../../ui/Table'
import Modal from '../../ui/Modal'
import { Input, Select } from '../../ui/Input'
import {
  FileText,
  Upload,
  Search,
  LayoutGrid,
  List,
  FileSpreadsheet,
  FileImage,
  Presentation,
  FileType2,
  Share2,
  Lock,
  UploadCloud,
} from 'lucide-react'

const DOCS = [
  { id: 1, name: 'Q2 Sales Report.pdf', type: 'pdf', size: '2.4 MB', modified: '2025-05-20', folder: 'Sales', shared: true },
  { id: 2, name: 'Employee Handbook.docx', type: 'doc', size: '840 KB', modified: '2025-04-10', folder: 'HR', shared: false },
  { id: 3, name: 'Marketing Budget 2025.xlsx', type: 'sheet', size: '1.1 MB', modified: '2025-05-15', folder: 'Marketing', shared: true },
  { id: 4, name: 'NDA Template.docx', type: 'doc', size: '320 KB', modified: '2025-03-22', folder: 'Legal', shared: false },
  { id: 5, name: 'Product Roadmap.pptx', type: 'slide', size: '5.8 MB', modified: '2025-05-18', folder: 'Product', shared: true },
  { id: 6, name: 'Server Architecture.png', type: 'image', size: '3.2 MB', modified: '2025-04-30', folder: 'Engineering', shared: false },
  { id: 7, name: 'Client Proposal - Acme.pdf', type: 'pdf', size: '1.6 MB', modified: '2025-05-21', folder: 'Sales', shared: true },
  { id: 8, name: 'Support SLA Policy.pdf', type: 'pdf', size: '210 KB', modified: '2025-02-14', folder: 'Support', shared: false },
]

const FOLDERS = ['All', 'Sales', 'HR', 'Marketing', 'Legal', 'Product', 'Engineering', 'Support']

const TYPE_STYLE = {
  pdf: { icon: FileType2, color: 'text-rose-400 bg-rose-500/10 border-rose-500/20' },
  doc: { icon: FileText, color: 'text-blue-400 bg-blue-500/10 border-blue-500/20' },
  sheet: { icon: FileSpreadsheet, color: 'text-emerald-400 bg-emerald-500/10 border-emerald-500/20' },
  slide: { icon: Presentation, color: 'text-amber-400 bg-amber-500/10 border-amber-500/20' },
  image: { icon: FileImage, color: 'text-violet-400 bg-violet-500/10 border-violet-500/20' },
}

const EMPTY_FORM = { name: '', folder: 'Sales', shared: false }

export default function Documents() {
  const [docs, setDocs] = useState([])
  const [folder, setFolder] = useState('All')
  const [search, setSearch] = useState('')
  const [view, setView] = useState('grid')
  const [showModal, setShowModal] = useState(false)
  const [saving, setSaving] = useState(false)
  const [formData, setFormData] = useState(EMPTY_FORM)

  useEffect(() => { fetchDocs() }, [])

  const fetchDocs = async () => {
    try {
      const res = await modulesService.getDocuments()
      const rows = res.data?.data ?? []
      setDocs(rows.map(d => ({
        id: d.id, name: d.name, type: d.type || (d.name.split('.').pop() || 'doc'),
        size: d.size || '—', modified: (d.created_at || '').split('T')[0],
        folder: d.folder || 'General', shared: d.visibility === 'Shared',
      })))
    } catch (err) {
      if (err?.response?.status === 401) toast.error('Please sign in to view documents')
      else toast.error('Failed to load documents')
    }
  }

  const filtered = docs.filter(d =>
    (folder === 'All' || d.folder === folder) &&
    d.name.toLowerCase().includes(search.toLowerCase())
  )

  const handleUpload = async (e) => {
    e.preventDefault()
    if (!formData.name) {
      toast.error('Please enter a file name')
      return
    }
    setSaving(true)
    const t = toast.loading('Saving document to database...')
    try {
      await modulesService.createDocument({
        name: formData.name,
        folder: formData.folder,
        visibility: formData.shared ? 'Shared' : 'Private',
        type: formData.name.split('.').pop() || 'doc',
      })
      toast.success('Document saved!', { id: t })
      setShowModal(false)
      setFormData(EMPTY_FORM)
      fetchDocs()
    } catch (err) {
      toast.error(err?.response?.status === 401 ? 'Not authorized — please sign in again' : (err?.response?.data?.message || 'Failed to save document'), { id: t })
    } finally { setSaving(false) }
  }

  const columns = [
    {
      label: 'Name',
      key: 'name',
      render: (val, row) => {
        const t = TYPE_STYLE[row.type] || TYPE_STYLE.doc
        return (
          <div className="flex items-center gap-3">
            <span className={`w-8 h-8 rounded-lg border flex items-center justify-center shrink-0 ${t.color}`}>
              <t.icon size={14} />
            </span>
            <span className="text-white font-medium">{val}</span>
          </div>
        )
      }
    },
    {
      label: 'Folder',
      key: 'folder',
      render: (val) => <span className="text-slate-400 font-medium">{val}</span>
    },
    {
      label: 'Size',
      key: 'size',
      render: (val) => <span className="text-slate-400 text-xs font-bold">{val}</span>
    },
    {
      label: 'Modified',
      key: 'modified',
      render: (val) => <span className="text-slate-400 text-xs font-medium">{new Date(val).toLocaleDateString()}</span>
    },
    {
      label: 'Visibility',
      key: 'shared',
      render: (val) => (
        <span className={`text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border inline-flex items-center gap-1.5
          ${val ? 'text-indigo-400 bg-indigo-500/10 border-indigo-500/20' : 'text-slate-500 bg-slate-500/10 border-slate-500/20'}`}>
          {val ? <Share2 size={10} /> : <Lock size={10} />}
          {val ? 'Shared' : 'Private'}
        </span>
      )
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
              <FileText size={18} className="text-indigo-400" />
            </div>
            <span className="text-[10px] font-bold text-indigo-400 uppercase tracking-[0.3em]">Knowledge Base</span>
          </motion.div>
          <h1 className="text-5xl font-black text-white tracking-tightest">Documents</h1>
          <p className="text-slate-500 text-sm mt-2 font-medium max-w-md">{docs.length} files across {FOLDERS.length - 1} folders — organize, share, and find everything fast.</p>
        </div>
        <div className="flex items-center gap-4">
          <Button variant="primary" size="md" icon={<Upload size={18} />} onClick={() => setShowModal(true)}>Upload</Button>
        </div>
      </div>

      <div className="space-y-6">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
          <div className="flex gap-2 p-1 bg-white/[0.03] border border-white/[0.05] rounded-xl overflow-x-auto scrollbar-hide">
            {FOLDERS.map(f => (
              <button
                key={f}
                onClick={() => setFolder(f)}
                className={`px-4 py-2 rounded-lg text-[10px] font-bold uppercase tracking-widest transition-all whitespace-nowrap
                  ${folder === f ? 'bg-indigo-500 text-white shadow-lg' : 'text-slate-500 hover:text-white hover:bg-white/[0.05]'}`}
              >
                {f}
              </button>
            ))}
          </div>
          <div className="flex items-center gap-3">
            <div className="relative group min-w-[240px]">
              <Search size={16} className="absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-indigo-400 transition-colors" />
              <input
                value={search}
                onChange={e => setSearch(e.target.value)}
                placeholder="Search files..."
                className="w-full pl-12 pr-4 py-3 bg-white/[0.02] border border-white/[0.05] rounded-xl text-sm text-white focus:outline-none focus:border-indigo-500/30 transition-all"
              />
            </div>
            <div className="flex gap-1 p-1 bg-white/[0.03] border border-white/[0.05] rounded-xl">
              {[
                { key: 'grid', icon: LayoutGrid },
                { key: 'list', icon: List },
              ].map(v => (
                <button
                  key={v.key}
                  onClick={() => setView(v.key)}
                  className={`p-2.5 rounded-lg transition-all
                    ${view === v.key ? 'bg-indigo-500 text-white shadow-lg' : 'text-slate-500 hover:text-white hover:bg-white/[0.05]'}`}
                >
                  <v.icon size={16} />
                </button>
              ))}
            </div>
          </div>
        </div>

        {view === 'grid' ? (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
            {filtered.map((d, i) => {
              const t = TYPE_STYLE[d.type] || TYPE_STYLE.doc
              return (
                <GlassCard key={d.id} delay={i * 0.05} className="cursor-pointer">
                  <div className="flex items-start justify-between mb-4">
                    <div className={`w-10 h-10 rounded-xl border flex items-center justify-center ${t.color}`}>
                      <t.icon size={18} />
                    </div>
                    {d.shared && (
                      <span className="text-[10px] px-2 py-0.5 rounded-lg font-black uppercase tracking-widest border text-indigo-400 bg-indigo-500/10 border-indigo-500/20 inline-flex items-center gap-1.5">
                        <Share2 size={10} /> Shared
                      </span>
                    )}
                  </div>
                  <p className="text-white text-sm font-bold truncate mb-2">{d.name}</p>
                  <div className="flex items-center justify-between">
                    <span className="text-slate-500 text-[10px] font-bold uppercase tracking-widest">{d.size}</span>
                    <span className="text-slate-600 text-[10px] font-bold uppercase tracking-widest">{new Date(d.modified).toLocaleDateString()}</span>
                  </div>
                </GlassCard>
              )
            })}
            {filtered.length === 0 && (
              <div className="col-span-full text-center py-16 text-slate-500 text-xs font-bold uppercase tracking-widest opacity-60">No files found</div>
            )}
          </div>
        ) : (
          <Table columns={columns} data={filtered} emptyMessage="No files found" />
        )}
      </div>

      {/* Upload Modal */}
      <Modal
        open={showModal}
        onClose={() => setShowModal(false)}
        title="Upload New Document"
        footer={
          <>
            <Button variant="secondary" onClick={() => setShowModal(false)}>Cancel</Button>
            <Button variant="primary" onClick={handleUpload}>Upload File</Button>
          </>
        }
      >
        <form onSubmit={handleUpload} className="space-y-6">
          <Input
            label="File Name"
            value={formData.name}
            onChange={e => setFormData({ ...formData, name: e.target.value })}
            placeholder="e.g. Q3 Sales Report.pdf"
          />
          <div className="grid grid-cols-2 gap-4">
            <Select
              label="Target Folder"
              value={formData.folder}
              onChange={e => setFormData({ ...formData, folder: e.target.value })}
            >
              {FOLDERS.filter(f => f !== 'All').map(f => <option key={f} value={f}>{f}</option>)}
            </Select>
            <Select
              label="Visibility"
              value={formData.shared}
              onChange={e => setFormData({ ...formData, shared: e.target.value === 'true' })}
            >
              <option value="false">Private</option>
              <option value="true">Shared</option>
            </Select>
          </div>
          <div className="p-10 border-2 border-dashed border-white/10 rounded-[2rem] flex flex-col items-center justify-center gap-4 bg-white/[0.01]">
            <div className="w-16 h-16 rounded-2xl bg-indigo-500/10 border border-indigo-500/20 flex items-center justify-center">
              <UploadCloud size={28} className="text-indigo-400" />
            </div>
            <p className="text-slate-400 text-sm font-medium">Click or drag file to this area to upload</p>
          </div>
        </form>
      </Modal>
    </div>
  )
}
